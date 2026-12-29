<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('ArsipBerkasModel')) {
    require_once $sarsipRoot . '/models/ArsipBerkasModel.php';
}
if (!class_exists('RetentionService')) {
    require_once $sarsipRoot . '/services/RetentionService.php';
}

final class ArsipPemindahanModel extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_DISAHKAN = 'disahkan';
    public const STATUS_LIST = [self::STATUS_DRAFT, self::STATUS_DISAHKAN];

    public const ELIGIBLE_PENYUSUTAN_STATUSES = ['inaktif', 'usul_pindah'];
    public const DEFAULT_LOKASI_TUJUAN = 'Unit Kearsipan Kantor Pencarian dan Pertolongan Kelas A Kendari';

    /**
     * List all transfer minutes (Berita Acara Pemindahan) with aggregated berkas summary.
     *
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function all(array $filters = []): array
    {
        $where = [];
        $params = [];

        if (isset($filters['tahun']) && (int) $filters['tahun'] >= 2000 && (int) $filters['tahun'] <= 2155) {
            $where[] = 'p.tahun_pelaporan = ?';
            $params[] = (int) $filters['tahun'];
        }
        if (!empty($filters['status'])) {
            $st = strtolower(trim((string) $filters['status']));
            if (in_array($st, self::STATUS_LIST, true)) {
                $where[] = 'p.status = ?';
                $params[] = $st;
            }
        }
        if (!empty($filters['q'])) {
            $like = '%' . trim((string) $filters['q']) . '%';
            $where[] = '(p.nomor_ba LIKE ? OR p.pihak_pertama_nama LIKE ? OR p.pihak_kedua_nama LIKE ? OR p.lokasi_tujuan LIKE ? OR p.keterangan LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like);
        }

        $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

        $sql = 'SELECT p.*,
                       COALESCE(agg.jumlah_berkas, 0) AS jumlah_berkas,
                       COALESCE(agg.total_item, 0) AS total_item,
                       COALESCE(agg.total_lembar, 0) AS total_lembar,
                       agg.kurun_waktu_awal,
                       agg.kurun_waktu_akhir,
                       u.nama_lengkap AS created_by_name
                FROM arsip_pemindahan p
                LEFT JOIN (
                    SELECT d.id_pemindahan,
                           COUNT(*) AS jumlah_berkas,
                           COALESCE(SUM(dc.jumlah_item), 0) AS total_item,
                           COALESCE(SUM(dc.total_lembar), 0) AS total_lembar,
                           MIN(b.kurun_waktu_awal) AS kurun_waktu_awal,
                           MAX(b.kurun_waktu_akhir) AS kurun_waktu_akhir
                    FROM arsip_pemindahan_detail d
                    INNER JOIN arsip_berkas b ON b.id_berkas = d.id_berkas
                    LEFT JOIN (
                        SELECT id_berkas,
                               COUNT(*) AS jumlah_item,
                               COALESCE(SUM(jumlah_lembar), 0) AS total_lembar
                        FROM documents
                        WHERE id_berkas IS NOT NULL
                        GROUP BY id_berkas
                    ) dc ON dc.id_berkas = b.id_berkas
                    GROUP BY d.id_pemindahan
                ) agg ON agg.id_pemindahan = p.id_pemindahan
                LEFT JOIN users u ON u.id_user = p.created_by'
            . $whereSql
            . ' ORDER BY p.tgl_pemindahan DESC, p.id_pemindahan DESC';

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
        $stmt = $this->db->prepare(
            'SELECT p.*,
                    COALESCE(agg.jumlah_berkas, 0) AS jumlah_berkas,
                    COALESCE(agg.total_item, 0) AS total_item,
                    COALESCE(agg.total_lembar, 0) AS total_lembar,
                    agg.kurun_waktu_awal,
                    agg.kurun_waktu_akhir,
                    u.nama_lengkap AS created_by_name
             FROM arsip_pemindahan p
             LEFT JOIN (
                 SELECT d.id_pemindahan,
                        COUNT(*) AS jumlah_berkas,
                        COALESCE(SUM(dc.jumlah_item), 0) AS total_item,
                        COALESCE(SUM(dc.total_lembar), 0) AS total_lembar,
                        MIN(b.kurun_waktu_awal) AS kurun_waktu_awal,
                        MAX(b.kurun_waktu_akhir) AS kurun_waktu_akhir
                 FROM arsip_pemindahan_detail d
                 INNER JOIN arsip_berkas b ON b.id_berkas = d.id_berkas
                 LEFT JOIN (
                     SELECT id_berkas,
                            COUNT(*) AS jumlah_item,
                            COALESCE(SUM(jumlah_lembar), 0) AS total_lembar
                     FROM documents
                     WHERE id_berkas IS NOT NULL
                     GROUP BY id_berkas
                 ) dc ON dc.id_berkas = b.id_berkas
                 GROUP BY d.id_pemindahan
             ) agg ON agg.id_pemindahan = p.id_pemindahan
             LEFT JOIN users u ON u.id_user = p.created_by
             WHERE p.id_pemindahan = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $this->normalizeRow($row) : null;
    }

    /**
     * Load BA with ordered berkas list and optional nested item rows.
     *
     * @return array<string, mixed>|null
     */
    public function findWithBerkas(int $id, bool $includeItems = false): ?array
    {
        $ba = $this->find($id);
        if ($ba === null) {
            return null;
        }

        $sql = 'SELECT d.id_detail, d.id_pemindahan, d.id_berkas, d.no_urut_pindah,
                       b.tahun_berkas, b.grup_primer, b.no_berkas, b.kode_klasifikasi,
                       b.judul_berkas, b.kurun_waktu_awal, b.kurun_waktu_akhir,
                       b.skkaad, b.is_vital, b.is_terjaga, b.lokasi_simpan,
                       b.status_berkas, b.tgl_mulai_berkas, b.tgl_tutup_berkas,
                       b.tgl_akhir_aktif, b.tgl_akhir_inaktif, b.nasib_akhir,
                       b.status_penyusutan,
                       k.nama AS nama_klasifikasi,
                       COALESCE(dc.jumlah_item, 0) AS jumlah_item,
                       COALESCE(dc.total_lembar, 0) AS total_lembar
                FROM arsip_pemindahan_detail d
                INNER JOIN arsip_berkas b ON b.id_berkas = d.id_berkas
                LEFT JOIN klasifikasi_arsip k ON k.kode = b.kode_klasifikasi
                LEFT JOIN (
                    SELECT id_berkas,
                           COUNT(*) AS jumlah_item,
                           COALESCE(SUM(jumlah_lembar), 0) AS total_lembar
                    FROM documents
                    WHERE id_berkas IS NOT NULL
                    GROUP BY id_berkas
                ) dc ON dc.id_berkas = b.id_berkas
                WHERE d.id_pemindahan = ?
                ORDER BY d.no_urut_pindah ASC, b.tahun_berkas ASC, b.no_berkas ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        $berkasRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $totalItem = 0;
        $totalLembar = 0;
        $minTahun = null;
        $maxTahun = null;
        $berkasIds = [];

        foreach ($berkasRows as &$br) {
            $br['id_detail'] = (int) $br['id_detail'];
            $br['id_pemindahan'] = (int) $br['id_pemindahan'];
            $br['id_berkas'] = (int) $br['id_berkas'];
            $br['no_urut_pindah'] = (int) $br['no_urut_pindah'];
            $br['tahun_berkas'] = (int) $br['tahun_berkas'];
            $br['no_berkas'] = (int) $br['no_berkas'];
            $br['kurun_waktu_awal'] = (int) $br['kurun_waktu_awal'];
            $br['kurun_waktu_akhir'] = (int) $br['kurun_waktu_akhir'];
            $br['is_vital'] = (int) ($br['is_vital'] ?? 0);
            $br['is_terjaga'] = (int) ($br['is_terjaga'] ?? 0);
            $br['jumlah_item'] = (int) ($br['jumlah_item'] ?? 0);
            $br['total_lembar'] = (int) ($br['total_lembar'] ?? 0);
            $br['kurun_waktu_label'] = self::formatKurunWaktu($br['kurun_waktu_awal'], $br['kurun_waktu_akhir']);
            $br['items'] = [];

            $totalItem += $br['jumlah_item'];
            $totalLembar += $br['total_lembar'];
            $berkasIds[] = $br['id_berkas'];

            if ($br['kurun_waktu_awal'] > 0 && ($minTahun === null || $br['kurun_waktu_awal'] < $minTahun)) {
                $minTahun = $br['kurun_waktu_awal'];
            }
            if ($br['kurun_waktu_akhir'] > 0 && ($maxTahun === null || $br['kurun_waktu_akhir'] > $maxTahun)) {
                $maxTahun = $br['kurun_waktu_akhir'];
            }
        }
        unset($br);

        if ($includeItems && $berkasIds !== []) {
            $in = implode(',', array_fill(0, count($berkasIds), '?'));
            $itemStmt = $this->db->prepare(
                "SELECT id_doc, id_berkas, no_item_arsip, nomor_surat, tgl_surat,
                        judul, uraian_informasi, jumlah_lembar, media_arsip, skkaad, is_vital
                 FROM documents
                 WHERE id_berkas IN ({$in})
                 ORDER BY id_berkas ASC, no_item_arsip ASC, tgl_surat ASC, id_doc ASC"
            );
            $itemStmt->execute($berkasIds);
            $grouped = [];
            foreach ($itemStmt->fetchAll(PDO::FETCH_ASSOC) as $it) {
                $bid = (int) $it['id_berkas'];
                $it['id_doc'] = (int) $it['id_doc'];
                $it['id_berkas'] = $bid;
                $it['no_item_arsip'] = (int) ($it['no_item_arsip'] ?? 1);
                $it['jumlah_lembar'] = (int) ($it['jumlah_lembar'] ?? 1);
                $it['is_vital'] = (int) ($it['is_vital'] ?? 0);
                $grouped[$bid][] = $it;
            }
            foreach ($berkasRows as &$br) {
                $br['items'] = $grouped[$br['id_berkas']] ?? [];
            }
            unset($br);
        }

        $ba['berkas'] = $berkasRows;
        $ba['jumlah_berkas'] = count($berkasRows);
        $ba['total_item'] = $totalItem;
        $ba['total_lembar'] = $totalLembar;
        $ba['kurun_waktu_awal'] = $minTahun;
        $ba['kurun_waktu_akhir'] = $maxTahun;
        $ba['kurun_waktu_label'] = self::formatKurunWaktu($minTahun, $maxTahun);

        return $ba;
    }

    /**
     * List berkas eligible for inactive archive transfer.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listEligibleBerkas(int $excludePemindahanId = 0): array
    {
        $orderSql = self::buildOfficialGroupOrderSql('b.grup_primer');
        $params = [];
        $excludeSql = 'b.id_pemindahan IS NULL';
        if ($excludePemindahanId > 0) {
            $excludeSql = '(b.id_pemindahan IS NULL OR b.id_pemindahan = ?)';
            $params[] = $excludePemindahanId;
        }

        $sql = "SELECT b.id_berkas, b.tahun_berkas, b.grup_primer, b.no_berkas,
                       b.kode_klasifikasi, b.judul_berkas, b.kurun_waktu_awal, b.kurun_waktu_akhir,
                       b.skkaad, b.is_vital, b.is_terjaga, b.tgl_akhir_aktif, b.tgl_akhir_inaktif,
                       b.nasib_akhir, b.status_penyusutan, b.id_pemindahan,
                       k.nama AS nama_klasifikasi,
                       COALESCE(dc.jumlah_item, 0) AS jumlah_item,
                       COALESCE(dc.total_lembar, 0) AS total_lembar
                FROM arsip_berkas b
                LEFT JOIN klasifikasi_arsip k ON k.kode = b.kode_klasifikasi
                LEFT JOIN (
                    SELECT id_berkas,
                           COUNT(*) AS jumlah_item,
                           COALESCE(SUM(jumlah_lembar), 0) AS total_lembar
                    FROM documents
                    WHERE id_berkas IS NOT NULL
                    GROUP BY id_berkas
                ) dc ON dc.id_berkas = b.id_berkas
                WHERE b.status_penyusutan IN ('inaktif', 'usul_pindah')
                  AND {$excludeSql}
                ORDER BY {$orderSql}, b.grup_primer ASC, b.tahun_berkas ASC, b.no_berkas ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$r) {
            $r['id_berkas'] = (int) $r['id_berkas'];
            $r['tahun_berkas'] = (int) $r['tahun_berkas'];
            $r['no_berkas'] = (int) $r['no_berkas'];
            $r['kurun_waktu_awal'] = (int) $r['kurun_waktu_awal'];
            $r['kurun_waktu_akhir'] = (int) $r['kurun_waktu_akhir'];
            $r['is_vital'] = (int) ($r['is_vital'] ?? 0);
            $r['is_terjaga'] = (int) ($r['is_terjaga'] ?? 0);
            $r['id_pemindahan'] = $r['id_pemindahan'] !== null ? (int) $r['id_pemindahan'] : null;
            $r['jumlah_item'] = (int) ($r['jumlah_item'] ?? 0);
            $r['total_lembar'] = (int) ($r['total_lembar'] ?? 0);
            $r['kurun_waktu_label'] = self::formatKurunWaktu($r['kurun_waktu_awal'], $r['kurun_waktu_akhir']);
        }
        unset($r);

        return $rows;
    }

    /**
     * Create a draft Berita Acara Pemindahan and link eligible berkas inside one transaction.
     *
     * @param array<string, mixed> $data
     * @param int[] $berkasIds
     */
    public function create(array $data, array $berkasIds, int $userId): int
    {
        $clean = $this->validatePayload($data);
        $ids = self::normalizeBerkasIds($berkasIds);

        $startedTx = !$this->db->inTransaction();
        if ($startedTx) {
            $this->db->beginTransaction();
        }
        try {
            if ($ids !== []) {
                $this->assertEligibleForBa($ids, 0);
            }

            $ins = $this->db->prepare(
                'INSERT INTO arsip_pemindahan (
                    nomor_ba, tgl_pemindahan, tahun_pelaporan,
                    pihak_pertama_pegawai_id, pihak_pertama_nama, pihak_pertama_nip, pihak_pertama_pangkat, pihak_pertama_jabatan,
                    pihak_kedua_pegawai_id, pihak_kedua_nama, pihak_kedua_nip, pihak_kedua_pangkat, pihak_kedua_jabatan,
                    mengetahui_pegawai_id, mengetahui_nama, mengetahui_nip, mengetahui_pangkat, mengetahui_jabatan,
                    lokasi_tujuan, keterangan, status, created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'draft\', ?)'
            );
            $ins->execute([
                $clean['nomor_ba'],
                $clean['tgl_pemindahan'],
                $clean['tahun_pelaporan'],
                $clean['pihak_pertama_pegawai_id'],
                $clean['pihak_pertama_nama'],
                $clean['pihak_pertama_nip'],
                $clean['pihak_pertama_pangkat'],
                $clean['pihak_pertama_jabatan'],
                $clean['pihak_kedua_pegawai_id'],
                $clean['pihak_kedua_nama'],
                $clean['pihak_kedua_nip'],
                $clean['pihak_kedua_pangkat'],
                $clean['pihak_kedua_jabatan'],
                $clean['mengetahui_pegawai_id'],
                $clean['mengetahui_nama'],
                $clean['mengetahui_nip'],
                $clean['mengetahui_pangkat'],
                $clean['mengetahui_jabatan'],
                $clean['lokasi_tujuan'],
                $clean['keterangan'],
                $userId > 0 ? $userId : null,
            ]);

            $newId = (int) $this->db->lastInsertId();
            $this->syncBerkasLinks($newId, $ids);

            if ($startedTx) {
                $this->db->commit();
            }
            return $newId;
        } catch (Throwable $e) {
            if ($startedTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Update a draft BA Pemindahan and its linked berkas. Locked once status = 'disahkan'.
     *
     * @param array<string, mixed> $data
     * @param int[] $berkasIds
     */
    public function update(int $id, array $data, array $berkasIds): bool
    {
        if ($id <= 0) {
            return false;
        }

        $clean = $this->validatePayload($data);
        $ids = self::normalizeBerkasIds($berkasIds);

        $startedTx = !$this->db->inTransaction();
        if ($startedTx) {
            $this->db->beginTransaction();
        }
        try {
            $lockStmt = $this->db->prepare(
                'SELECT id_pemindahan, status FROM arsip_pemindahan WHERE id_pemindahan = ? FOR UPDATE'
            );
            $lockStmt->execute([$id]);
            $existing = $lockStmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($existing)) {
                if ($startedTx) {
                    $this->db->rollBack();
                }
                return false;
            }
            if ((string) $existing['status'] === self::STATUS_DISAHKAN) {
                throw new InvalidArgumentException('Berita Acara Pemindahan sudah disahkan dan terkunci dari perubahan.');
            }

            if ($ids !== []) {
                $this->assertEligibleForBa($ids, $id);
            }

            $upd = $this->db->prepare(
                'UPDATE arsip_pemindahan SET
                    nomor_ba = ?,
                    tgl_pemindahan = ?,
                    tahun_pelaporan = ?,
                    pihak_pertama_pegawai_id = ?,
                    pihak_pertama_nama = ?,
                    pihak_pertama_nip = ?,
                    pihak_pertama_pangkat = ?,
                    pihak_pertama_jabatan = ?,
                    pihak_kedua_pegawai_id = ?,
                    pihak_kedua_nama = ?,
                    pihak_kedua_nip = ?,
                    pihak_kedua_pangkat = ?,
                    pihak_kedua_jabatan = ?,
                    mengetahui_pegawai_id = ?,
                    mengetahui_nama = ?,
                    mengetahui_nip = ?,
                    mengetahui_pangkat = ?,
                    mengetahui_jabatan = ?,
                    lokasi_tujuan = ?,
                    keterangan = ?
                 WHERE id_pemindahan = ?'
            );
            $upd->execute([
                $clean['nomor_ba'],
                $clean['tgl_pemindahan'],
                $clean['tahun_pelaporan'],
                $clean['pihak_pertama_pegawai_id'],
                $clean['pihak_pertama_nama'],
                $clean['pihak_pertama_nip'],
                $clean['pihak_pertama_pangkat'],
                $clean['pihak_pertama_jabatan'],
                $clean['pihak_kedua_pegawai_id'],
                $clean['pihak_kedua_nama'],
                $clean['pihak_kedua_nip'],
                $clean['pihak_kedua_pangkat'],
                $clean['pihak_kedua_jabatan'],
                $clean['mengetahui_pegawai_id'],
                $clean['mengetahui_nama'],
                $clean['mengetahui_nip'],
                $clean['mengetahui_pangkat'],
                $clean['mengetahui_jabatan'],
                $clean['lokasi_tujuan'],
                $clean['keterangan'],
                $id,
            ]);

            $this->syncBerkasLinks($id, $ids);

            if ($startedTx) {
                $this->db->commit();
            }
            return true;
        } catch (Throwable $e) {
            if ($startedTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Finalize (sahkan) a draft BA Pemindahan: locks the BA and transitions all linked berkas to 'dipindahkan'.
     */
    public function sahkan(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        $startedTx = !$this->db->inTransaction();
        if ($startedTx) {
            $this->db->beginTransaction();
        }
        try {
            $lockStmt = $this->db->prepare(
                'SELECT id_pemindahan, status FROM arsip_pemindahan WHERE id_pemindahan = ? FOR UPDATE'
            );
            $lockStmt->execute([$id]);
            $existing = $lockStmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($existing)) {
                if ($startedTx) {
                    $this->db->rollBack();
                }
                return false;
            }
            if ((string) $existing['status'] === self::STATUS_DISAHKAN) {
                throw new InvalidArgumentException('Berita Acara Pemindahan sudah disahkan sebelumnya.');
            }

            $detStmt = $this->db->prepare(
                'SELECT id_berkas FROM arsip_pemindahan_detail WHERE id_pemindahan = ? ORDER BY no_urut_pindah ASC'
            );
            $detStmt->execute([$id]);
            $berkasIds = array_map('intval', $detStmt->fetchAll(PDO::FETCH_COLUMN));
            if ($berkasIds === []) {
                throw new InvalidArgumentException('Berita Acara belum memiliki berkas arsip yang akan dipindahkan.');
            }

            $this->assertEligibleForBa($berkasIds, $id);

            $in = implode(',', array_fill(0, count($berkasIds), '?'));
            $updBerkas = $this->db->prepare(
                "UPDATE arsip_berkas
                 SET status_penyusutan = 'dipindahkan', id_pemindahan = ?
                 WHERE id_berkas IN ({$in})"
            );
            $updBerkas->execute(array_merge([$id], $berkasIds));

            $this->db->prepare(
                "UPDATE arsip_pemindahan SET status = 'disahkan' WHERE id_pemindahan = ?"
            )->execute([$id]);

            if ($startedTx) {
                $this->db->commit();
            }
            return true;
        } catch (Throwable $e) {
            if ($startedTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Delete a draft BA Pemindahan and revert linked berkas to 'inaktif' with id_pemindahan = NULL.
     * Locked once status = 'disahkan'.
     */
    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        $startedTx = !$this->db->inTransaction();
        if ($startedTx) {
            $this->db->beginTransaction();
        }
        try {
            $lockStmt = $this->db->prepare(
                'SELECT id_pemindahan, status FROM arsip_pemindahan WHERE id_pemindahan = ? FOR UPDATE'
            );
            $lockStmt->execute([$id]);
            $existing = $lockStmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($existing)) {
                if ($startedTx) {
                    $this->db->rollBack();
                }
                return false;
            }
            if ((string) $existing['status'] === self::STATUS_DISAHKAN) {
                throw new InvalidArgumentException('Berita Acara Pemindahan sudah disahkan dan terkunci dari penghapusan.');
            }

            $revertStmt = $this->db->prepare(
                "UPDATE arsip_berkas
                 SET status_penyusutan = 'inaktif', id_pemindahan = NULL
                 WHERE id_pemindahan = ?
                   AND status_penyusutan IN ('usul_pindah', 'inaktif')"
            );
            $revertStmt->execute([$id]);

            $this->db->prepare(
                "DELETE FROM document_canvas_drafts WHERE doc_type = 'arsip_ba_pemindahan' AND ref_id = ?"
            )->execute([$id]);

            $this->db->prepare('DELETE FROM arsip_pemindahan WHERE id_pemindahan = ?')->execute([$id]);

            if ($startedTx) {
                $this->db->commit();
            }
            return true;
        } catch (Throwable $e) {
            if ($startedTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @return int[]
     */
    public function availableYears(): array
    {
        $stmt = $this->db->query(
            'SELECT DISTINCT tahun_pelaporan FROM arsip_pemindahan ORDER BY tahun_pelaporan DESC'
        );
        $years = $stmt ? array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN)) : [];
        $currentYear = (int) substr(RetentionService::todayWita(), 0, 4);
        if (!in_array($currentYear, $years, true)) {
            $years[] = $currentYear;
            rsort($years);
        }
        return $years;
    }

    /**
     * @return array{total: int, draft: int, disahkan: int, total_berkas_dipindahkan: int}
     */
    public function stats(?int $tahun = null): array
    {
        $params = [];
        $whereSql = '';
        if ($tahun !== null && $tahun >= 2000 && $tahun <= 2155) {
            $whereSql = ' WHERE p.tahun_pelaporan = ?';
            $params[] = $tahun;
        }

        $stmt = $this->db->prepare(
            "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN p.status = 'draft' THEN 1 ELSE 0 END) AS draft,
                SUM(CASE WHEN p.status = 'disahkan' THEN 1 ELSE 0 END) AS disahkan,
                COALESCE(SUM(CASE WHEN p.status = 'disahkan' THEN COALESCE(agg.cnt, 0) ELSE 0 END), 0) AS total_berkas_dipindahkan
             FROM arsip_pemindahan p
             LEFT JOIN (
                 SELECT id_pemindahan, COUNT(*) AS cnt
                 FROM arsip_pemindahan_detail
                 GROUP BY id_pemindahan
             ) agg ON agg.id_pemindahan = p.id_pemindahan" . $whereSql
        );
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'total' => (int) ($row['total'] ?? 0),
            'draft' => (int) ($row['draft'] ?? 0),
            'disahkan' => (int) ($row['disahkan'] ?? 0),
            'total_berkas_dipindahkan' => (int) ($row['total_berkas_dipindahkan'] ?? 0),
        ];
    }

    public static function formatKurunWaktu(?int $awal, ?int $akhir): string
    {
        $a = (int) ($awal ?? 0);
        $b = (int) ($akhir ?? 0);
        if ($a <= 0 && $b <= 0) {
            return '-';
        }
        if ($a <= 0) {
            return (string) $b;
        }
        if ($b <= 0 || $a === $b) {
            return (string) $a;
        }
        return $a < $b ? "{$a}–{$b}" : "{$b}–{$a}";
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function validatePayload(array $data): array
    {
        $nomorBa = trim((string) ($data['nomor_ba'] ?? ''));
        if ($nomorBa === '') {
            throw new InvalidArgumentException('Nomor Berita Acara wajib diisi.');
        }
        $nomorBa = mb_substr($nomorBa, 0, 120, 'UTF-8');

        $tgl = trim((string) ($data['tgl_pemindahan'] ?? ''));
        if ($tgl === '') {
            $tgl = RetentionService::todayWita();
        } elseif (!RetentionService::isValidDate($tgl)) {
            throw new InvalidArgumentException('Tanggal pemindahan tidak valid (format YYYY-MM-DD).');
        }

        $tahunDefault = (int) substr($tgl, 0, 4);
        $tahun = isset($data['tahun_pelaporan']) && is_numeric($data['tahun_pelaporan'])
            ? (int) $data['tahun_pelaporan']
            : $tahunDefault;
        if ($tahun < 2000 || $tahun > 2155) {
            $tahun = $tahunDefault;
        }

        $p1 = $this->resolveSignatory($data, 'pihak_pertama', true, 'Pihak Pertama');
        $p2 = $this->resolveSignatory($data, 'pihak_kedua', true, 'Pihak Kedua');
        $mk = $this->resolveSignatory($data, 'mengetahui', false, 'Mengetahui');

        $lokasiTujuan = trim((string) ($data['lokasi_tujuan'] ?? ''));
        if ($lokasiTujuan === '') {
            $lokasiTujuan = self::DEFAULT_LOKASI_TUJUAN;
        }
        $lokasiTujuan = mb_substr($lokasiTujuan, 0, 150, 'UTF-8');

        $keteranganRaw = trim((string) ($data['keterangan'] ?? ''));
        $keterangan = $keteranganRaw !== '' ? $keteranganRaw : null;

        return [
            'nomor_ba' => $nomorBa,
            'tgl_pemindahan' => $tgl,
            'tahun_pelaporan' => $tahun,
            'pihak_pertama_pegawai_id' => $p1['pegawai_id'],
            'pihak_pertama_nama' => $p1['nama'],
            'pihak_pertama_nip' => $p1['nip'],
            'pihak_pertama_pangkat' => $p1['pangkat'],
            'pihak_pertama_jabatan' => $p1['jabatan'],
            'pihak_kedua_pegawai_id' => $p2['pegawai_id'],
            'pihak_kedua_nama' => $p2['nama'],
            'pihak_kedua_nip' => $p2['nip'],
            'pihak_kedua_pangkat' => $p2['pangkat'],
            'pihak_kedua_jabatan' => $p2['jabatan'],
            'mengetahui_pegawai_id' => $mk['pegawai_id'],
            'mengetahui_nama' => $mk['nama'],
            'mengetahui_nip' => $mk['nip'],
            'mengetahui_pangkat' => $mk['pangkat'],
            'mengetahui_jabatan' => $mk['jabatan'],
            'lokasi_tujuan' => $lokasiTujuan,
            'keterangan' => $keterangan,
        ];
    }

    /**
     * Resolve signatory identity with optional minimal lookup from pegawai table,
     * preserving manual override for external Unit Kearsipan recipients.
     *
     * @param array<string, mixed> $data
     * @return array{pegawai_id: int|null, nama: string|null, nip: string|null, pangkat: string|null, jabatan: string|null}
     */
    private function resolveSignatory(array $data, string $prefix, bool $required, string $label): array
    {
        $rawPegId = $data[$prefix . '_pegawai_id'] ?? null;
        $pegId = (is_numeric($rawPegId) && (int) $rawPegId > 0) ? (int) $rawPegId : null;
        $nama = trim((string) ($data[$prefix . '_nama'] ?? ''));
        $nip = trim((string) ($data[$prefix . '_nip'] ?? ''));
        $pangkat = trim((string) ($data[$prefix . '_pangkat'] ?? ''));
        $jabatan = trim((string) ($data[$prefix . '_jabatan'] ?? ''));

        if ($pegId !== null) {
            $stmt = $this->db->prepare(
                'SELECT id_pegawai, nama_lengkap, nip, pangkat_golongan, jabatan
                 FROM pegawai
                 WHERE id_pegawai = ?
                 LIMIT 1'
            );
            $stmt->execute([$pegId]);
            $peg = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($peg)) {
                throw new InvalidArgumentException("Data pegawai {$label} tidak ditemukan.");
            }
            if ($nama === '') {
                $nama = trim((string) ($peg['nama_lengkap'] ?? ''));
            }
            if ($nip === '') {
                $nip = trim((string) ($peg['nip'] ?? ''));
            }
            if ($pangkat === '') {
                $pangkat = trim((string) ($peg['pangkat_golongan'] ?? ''));
            }
            if ($jabatan === '') {
                $jabatan = trim((string) ($peg['jabatan'] ?? ''));
            }
        }

        if ($required) {
            if ($nama === '') {
                throw new InvalidArgumentException("Nama {$label} wajib diisi.");
            }
            if ($jabatan === '') {
                throw new InvalidArgumentException("Jabatan {$label} wajib diisi.");
            }
        }

        return [
            'pegawai_id' => $pegId,
            'nama' => $nama !== '' ? mb_substr($nama, 0, 150, 'UTF-8') : ($required ? '' : null),
            'nip' => $nip !== '' ? mb_substr($nip, 0, 50, 'UTF-8') : null,
            'pangkat' => $pangkat !== '' ? mb_substr($pangkat, 0, 100, 'UTF-8') : null,
            'jabatan' => $jabatan !== '' ? mb_substr($jabatan, 0, 150, 'UTF-8') : ($required ? '' : null),
        ];
    }

    /**
     * Lock and validate every requested berkas ID inside the caller's DB transaction.
     *
     * @param int[] $berkasIds
     */
    private function assertEligibleForBa(array $berkasIds, int $currentPemindahanId): void
    {
        if ($berkasIds === []) {
            return;
        }
        $in = implode(',', array_fill(0, count($berkasIds), '?'));
        $stmt = $this->db->prepare(
            "SELECT id_berkas, tahun_berkas, grup_primer, no_berkas, status_penyusutan, id_pemindahan
             FROM arsip_berkas
             WHERE id_berkas IN ({$in})
             FOR UPDATE"
        );
        $stmt->execute($berkasIds);
        $found = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $found[(int) $row['id_berkas']] = $row;
        }

        foreach ($berkasIds as $bid) {
            if (!isset($found[$bid])) {
                throw new InvalidArgumentException("Berkas arsip #{$bid} tidak ditemukan.");
            }
            $row = $found[$bid];
            $label = $row['grup_primer'] . ' #' . $row['no_berkas'] . ' (' . $row['tahun_berkas'] . ')';
            $status = strtolower(trim((string) ($row['status_penyusutan'] ?? '')));
            if (!in_array($status, self::ELIGIBLE_PENYUSUTAN_STATUSES, true)) {
                throw new InvalidArgumentException(
                    "Berkas {$label} berstatus '{$status}' dan tidak dapat dimasukkan ke Berita Acara Pemindahan."
                );
            }
            $linkedId = $row['id_pemindahan'] !== null ? (int) $row['id_pemindahan'] : 0;
            if ($linkedId > 0 && $linkedId !== $currentPemindahanId) {
                throw new InvalidArgumentException(
                    "Berkas {$label} sudah terdaftar pada Berita Acara Pemindahan aktif lain (#{$linkedId})."
                );
            }
        }
    }

    /**
     * Replace detail rows and synchronize single-active-BA link on arsip_berkas.
     *
     * @param int[] $newBerkasIds
     */
    private function syncBerkasLinks(int $idPemindahan, array $newBerkasIds): void
    {
        $oldStmt = $this->db->prepare(
            'SELECT id_berkas FROM arsip_pemindahan_detail WHERE id_pemindahan = ?'
        );
        $oldStmt->execute([$idPemindahan]);
        $oldIds = array_map('intval', $oldStmt->fetchAll(PDO::FETCH_COLUMN));

        $removedIds = array_values(array_diff($oldIds, $newBerkasIds));
        if ($removedIds !== []) {
            $inRem = implode(',', array_fill(0, count($removedIds), '?'));
            $rev = $this->db->prepare(
                "UPDATE arsip_berkas
                 SET status_penyusutan = 'inaktif', id_pemindahan = NULL
                 WHERE id_pemindahan = ?
                   AND status_penyusutan IN ('usul_pindah', 'inaktif')
                   AND id_berkas IN ({$inRem})"
            );
            $rev->execute(array_merge([$idPemindahan], $removedIds));
        }

        $this->db->prepare('DELETE FROM arsip_pemindahan_detail WHERE id_pemindahan = ?')->execute([$idPemindahan]);

        if ($newBerkasIds !== []) {
            $insDet = $this->db->prepare(
                'INSERT INTO arsip_pemindahan_detail (id_pemindahan, id_berkas, no_urut_pindah) VALUES (?, ?, ?)'
            );
            $urut = 1;
            foreach ($newBerkasIds as $bid) {
                $insDet->execute([$idPemindahan, $bid, $urut]);
                $urut++;
            }

            $inNew = implode(',', array_fill(0, count($newBerkasIds), '?'));
            $updNew = $this->db->prepare(
                "UPDATE arsip_berkas
                 SET status_penyusutan = 'usul_pindah', id_pemindahan = ?
                 WHERE id_berkas IN ({$inNew})"
            );
            $updNew->execute(array_merge([$idPemindahan], $newBerkasIds));
        }
    }

    /**
     * @param array<int, mixed> $rawIds
     * @return int[]
     */
    private static function normalizeBerkasIds(array $rawIds): array
    {
        $out = [];
        foreach ($rawIds as $val) {
            if (!is_numeric($val)) {
                continue;
            }
            $id = (int) $val;
            if ($id > 0 && !in_array($id, $out, true)) {
                $out[] = $id;
            }
        }
        return $out;
    }

    private static function buildOfficialGroupOrderSql(string $colExpr): string
    {
        $parts = ["CASE UPPER({$colExpr})"];
        $idx = 1;
        foreach (array_keys(ArsipBerkasModel::OFFICIAL_GROUP_ORDER) as $code) {
            $parts[] = "WHEN '{$code}' THEN {$idx}";
            $idx++;
        }
        $parts[] = 'ELSE 999 END';
        return implode(' ', $parts);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function normalizeRow(array $row): array
    {
        $row['id_pemindahan'] = (int) $row['id_pemindahan'];
        $row['tahun_pelaporan'] = (int) ($row['tahun_pelaporan'] ?? 0);
        foreach (['pihak_pertama_pegawai_id', 'pihak_kedua_pegawai_id', 'mengetahui_pegawai_id', 'created_by'] as $nullableInt) {
            $row[$nullableInt] = isset($row[$nullableInt]) && $row[$nullableInt] !== null
                ? (int) $row[$nullableInt]
                : null;
        }
        $row['jumlah_berkas'] = (int) ($row['jumlah_berkas'] ?? 0);
        $row['total_item'] = (int) ($row['total_item'] ?? 0);
        $row['total_lembar'] = (int) ($row['total_lembar'] ?? 0);
        $awal = isset($row['kurun_waktu_awal']) && $row['kurun_waktu_awal'] !== null ? (int) $row['kurun_waktu_awal'] : null;
        $akhir = isset($row['kurun_waktu_akhir']) && $row['kurun_waktu_akhir'] !== null ? (int) $row['kurun_waktu_akhir'] : null;
        $row['kurun_waktu_awal'] = $awal;
        $row['kurun_waktu_akhir'] = $akhir;
        $row['kurun_waktu_label'] = self::formatKurunWaktu($awal, $akhir);
        return $row;
    }
}
