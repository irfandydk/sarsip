<?php
declare(strict_types=1);

final class MasterSbuModel extends Model
{
    public const TIPE_JALDIS_KOTA = 'jaldis_kota';
    public const TIPE_UANG_SAKU = 'uang_saku_kegiatan';
    public const TIPE_REFERENSI_JALDIS = 'referensi_jaldis';
    public const TIPE_HONORARIUM = 'honorarium';

    public const TIPE_LIST = [
        self::TIPE_JALDIS_KOTA,
        self::TIPE_UANG_SAKU,
        self::TIPE_REFERENSI_JALDIS,
        self::TIPE_HONORARIUM,
    ];

    public const TIPE_LABELS = [
        self::TIPE_JALDIS_KOTA => 'Jaldis per Kota',
        self::TIPE_UANG_SAKU => 'Uang Saku Kegiatan',
        self::TIPE_REFERENSI_JALDIS => 'Referensi Jaldis',
        self::TIPE_HONORARIUM => 'Honorarium',
    ];

    public const SIFAT_LIST = ['batas_tertinggi', 'dapat_dilampaui'];
    public const MATA_UANG_LIST = ['IDR', 'USD'];

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function all(array $filters = []): array
    {
        $where = [];
        $params = [];

        if (isset($filters['tipe_tarif']) && $filters['tipe_tarif'] !== '') {
            $tipe = (string) $filters['tipe_tarif'];
            if (!in_array($tipe, self::TIPE_LIST, true)) {
                throw new InvalidArgumentException('Skema tarif SBU tidak valid.');
            }
            $where[] = 'tipe_tarif = ?';
            $params[] = $tipe;
        }

        if (isset($filters['kategori_kegiatan']) && $filters['kategori_kegiatan'] !== '') {
            $kat = (string) $filters['kategori_kegiatan'];
            if (!in_array($kat, SPPD_KATEGORI, true)) {
                throw new InvalidArgumentException('Kategori kegiatan tidak valid.');
            }
            $where[] = 'kategori_kegiatan = ?';
            $params[] = $kat;
        }

        if (isset($filters['tahun_anggaran']) && $filters['tahun_anggaran'] !== '') {
            $tahun = $this->validateTahun((int) $filters['tahun_anggaran']);
            $where[] = 'tahun_anggaran = ?';
            $params[] = $tahun;
        }

        if (array_key_exists('is_active', $filters) && $filters['is_active'] !== '' && $filters['is_active'] !== null) {
            $where[] = 'is_active = ?';
            $params[] = ((int) $filters['is_active'] === 1 || $filters['is_active'] === true) ? 1 : 0;
        }

        if (isset($filters['kelompok_sbm']) && trim((string) $filters['kelompok_sbm']) !== '') {
            $where[] = 'kelompok_sbm = ?';
            $params[] = trim((string) $filters['kelompok_sbm']);
        }

        if (isset($filters['search']) && trim((string) $filters['search']) !== '') {
            $like = '%' . trim((string) $filters['search']) . '%';
            $where[] = '(nama_tarif LIKE ? OR provinsi LIKE ? OR kota_tujuan LIKE ? OR kode_sbm LIKE ? OR kelompok_sbm LIKE ? OR keterangan LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql = 'SELECT id_sbu, tipe_tarif, kode_sbm, kelompok_sbm, sifat_biaya, kategori_kegiatan,
                       nama_tarif, provinsi, kota_tujuan, satuan, mata_uang,
                       uang_harian, uang_penginapan, uang_transport, rincian_json, keterangan,
                       tahun_anggaran, is_active, created_at
                FROM master_sbu';
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY tahun_anggaran DESC, tipe_tarif ASC, kelompok_sbm ASC, kode_sbm ASC, provinsi ASC, kota_tujuan ASC, nama_tarif ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        return array_map([self::class, 'hydrateRow'], $rows);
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
            'SELECT id_sbu, tipe_tarif, kode_sbm, kelompok_sbm, sifat_biaya, kategori_kegiatan,
                    nama_tarif, provinsi, kota_tujuan, satuan, mata_uang,
                    uang_harian, uang_penginapan, uang_transport, rincian_json, keterangan,
                    tahun_anggaran, is_active, created_at
             FROM master_sbu
             WHERE id_sbu = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        return self::hydrateRow($row);
    }

    /**
     * Daftar tarif aktif skema 'jaldis_kota' untuk tahun anggaran tertentu.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listKota(int $tahun): array
    {
        return $this->all([
            'tipe_tarif' => self::TIPE_JALDIS_KOTA,
            'tahun_anggaran' => $this->validateTahun($tahun),
            'is_active' => 1,
        ]);
    }

    /**
     * Daftar tarif aktif skema 'uang_saku_kegiatan' untuk tahun anggaran & kategori opsional.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listUangSaku(?string $kategori, int $tahun): array
    {
        $filters = [
            'tipe_tarif' => self::TIPE_UANG_SAKU,
            'tahun_anggaran' => $this->validateTahun($tahun),
            'is_active' => 1,
        ];
        if ($kategori !== null && trim($kategori) !== '') {
            $filters['kategori_kegiatan'] = trim($kategori);
        }
        return $this->all($filters);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $clean = $this->validatePayload($data, null);
        $stmt = $this->db->prepare(
            'INSERT INTO master_sbu
             (tipe_tarif, kode_sbm, kelompok_sbm, sifat_biaya, kategori_kegiatan, nama_tarif,
              provinsi, kota_tujuan, satuan, mata_uang,
              uang_harian, uang_penginapan, uang_transport, rincian_json, keterangan,
              tahun_anggaran, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $clean['tipe_tarif'],
            $clean['kode_sbm'],
            $clean['kelompok_sbm'],
            $clean['sifat_biaya'],
            $clean['kategori_kegiatan'],
            $clean['nama_tarif'],
            $clean['provinsi'],
            $clean['kota_tujuan'],
            $clean['satuan'],
            $clean['mata_uang'],
            $clean['uang_harian'],
            $clean['uang_penginapan'],
            $clean['uang_transport'],
            $clean['rincian_json'],
            $clean['keterangan'],
            $clean['tahun_anggaran'],
            $clean['is_active'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        if ($id <= 0) {
            return false;
        }
        $existing = $this->find($id);
        if ($existing === null) {
            return false;
        }
        $clean = $this->validatePayload($data, $existing);
        $stmt = $this->db->prepare(
            'UPDATE master_sbu
             SET tipe_tarif = ?, kode_sbm = ?, kelompok_sbm = ?, sifat_biaya = ?,
                 kategori_kegiatan = ?, nama_tarif = ?, provinsi = ?, kota_tujuan = ?,
                 satuan = ?, mata_uang = ?,
                 uang_harian = ?, uang_penginapan = ?, uang_transport = ?,
                 rincian_json = ?, keterangan = ?, tahun_anggaran = ?, is_active = ?
             WHERE id_sbu = ?'
        );
        $stmt->execute([
            $clean['tipe_tarif'],
            $clean['kode_sbm'],
            $clean['kelompok_sbm'],
            $clean['sifat_biaya'],
            $clean['kategori_kegiatan'],
            $clean['nama_tarif'],
            $clean['provinsi'],
            $clean['kota_tujuan'],
            $clean['satuan'],
            $clean['mata_uang'],
            $clean['uang_harian'],
            $clean['uang_penginapan'],
            $clean['uang_transport'],
            $clean['rincian_json'],
            $clean['keterangan'],
            $clean['tahun_anggaran'],
            $clean['is_active'],
            $id,
        ]);

        return true;
    }

    /**
     * Bulk import parsed SBM items inside a single transaction.
     *
     * @param array<int, array<string, mixed>> $items
     * @return array{inserted: int, updated: int, skipped: int, total: int, tahun_anggaran: int}
     */
    public function importSbmItems(array $items, string $mode = 'upsert'): array
    {
        $cleanMode = ($mode === 'skip') ? 'skip' : 'upsert';
        $inserted = 0;
        $updated = 0;
        $skipped = 0;
        $tahunRef = SppdModel::currentYearWita();

        $findStmt = $this->db->prepare(
            'SELECT id_sbu, kode_sbm, kelompok_sbm, sifat_biaya, satuan, mata_uang, rincian_json, keterangan
             FROM master_sbu
             WHERE tahun_anggaran = ? AND tipe_tarif = ? AND nama_tarif = ? AND (kode_sbm <=> ?)
             LIMIT 1'
        );

        $insStmt = $this->db->prepare(
            'INSERT INTO master_sbu
             (tipe_tarif, kode_sbm, kelompok_sbm, sifat_biaya, kategori_kegiatan, nama_tarif,
              provinsi, kota_tujuan, satuan, mata_uang,
              uang_harian, uang_penginapan, uang_transport, rincian_json, keterangan,
              tahun_anggaran, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $updStmt = $this->db->prepare(
            'UPDATE master_sbu
             SET kelompok_sbm = ?, sifat_biaya = ?, kategori_kegiatan = ?, provinsi = ?, kota_tujuan = ?,
                 satuan = ?, mata_uang = ?, uang_harian = ?, uang_penginapan = ?, uang_transport = ?,
                 rincian_json = ?, keterangan = ?, is_active = ?
             WHERE id_sbu = ?'
        );

        $this->db->beginTransaction();
        try {
            foreach ($items as $rawItem) {
                if (!is_array($rawItem)) {
                    continue;
                }
                $clean = $this->validatePayload($rawItem, null);
                $tahunRef = (int) $clean['tahun_anggaran'];

                $findStmt->execute([
                    $clean['tahun_anggaran'],
                    $clean['tipe_tarif'],
                    $clean['nama_tarif'],
                    $clean['kode_sbm'],
                ]);
                $existing = $findStmt->fetch();

                if (is_array($existing)) {
                    if ($cleanMode === 'skip') {
                        $skipped++;
                        continue;
                    }
                    $updStmt->execute([
                        $clean['kelompok_sbm'],
                        $clean['sifat_biaya'],
                        $clean['kategori_kegiatan'],
                        $clean['provinsi'],
                        $clean['kota_tujuan'],
                        $clean['satuan'],
                        $clean['mata_uang'],
                        $clean['uang_harian'],
                        $clean['uang_penginapan'],
                        $clean['uang_transport'],
                        $clean['rincian_json'],
                        $clean['keterangan'],
                        $clean['is_active'],
                        (int) $existing['id_sbu'],
                    ]);
                    $updated++;
                } else {
                    $insStmt->execute([
                        $clean['tipe_tarif'],
                        $clean['kode_sbm'],
                        $clean['kelompok_sbm'],
                        $clean['sifat_biaya'],
                        $clean['kategori_kegiatan'],
                        $clean['nama_tarif'],
                        $clean['provinsi'],
                        $clean['kota_tujuan'],
                        $clean['satuan'],
                        $clean['mata_uang'],
                        $clean['uang_harian'],
                        $clean['uang_penginapan'],
                        $clean['uang_transport'],
                        $clean['rincian_json'],
                        $clean['keterangan'],
                        $clean['tahun_anggaran'],
                        $clean['is_active'],
                    ]);
                    $inserted++;
                }
            }
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        return [
            'inserted' => $inserted,
            'updated' => $updated,
            'skipped' => $skipped,
            'total' => $inserted + $updated + $skipped,
            'tahun_anggaran' => $tahunRef,
        ];
    }

    /**
     * @return string[]
     */
    public function kelompokList(): array
    {
        $rows = $this->db->query(
            "SELECT DISTINCT kelompok_sbm
             FROM master_sbu
             WHERE kelompok_sbm IS NOT NULL AND kelompok_sbm <> ''
             ORDER BY kelompok_sbm ASC"
        )->fetchAll(PDO::FETCH_COLUMN);
        return array_values(array_map('strval', $rows));
    }

    public function delete(int $id): bool
    {
        if ($id <= 0 || $this->find($id) === null) {
            return false;
        }

        $chkSppd = $this->db->prepare('SELECT COUNT(*) FROM sppd_perjalanan WHERE id_sbu_kota = ?');
        $chkSppd->execute([$id]);
        $chkPeserta = $this->db->prepare('SELECT COUNT(*) FROM sppd_peserta WHERE id_sbu_tarif = ?');
        $chkPeserta->execute([$id]);

        if ((int) $chkSppd->fetchColumn() > 0 || (int) $chkPeserta->fetchColumn() > 0) {
            throw new InvalidArgumentException(
                'Tarif SBU sedang digunakan pada perjalanan dinas sehingga tidak dapat dihapus. Nonaktifkan statusnya sebagai gantinya.'
            );
        }

        $stmt = $this->db->prepare('DELETE FROM master_sbu WHERE id_sbu = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * @return int[]
     */
    public function tahunList(): array
    {
        $currentYear = SppdModel::currentYearWita();
        $years = [$currentYear];
        $rows = $this->db->query('SELECT DISTINCT tahun_anggaran FROM master_sbu ORDER BY tahun_anggaran DESC')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($rows as $yr) {
            $y = (int) $yr;
            if ($y >= 2000 && $y <= 2155 && !in_array($y, $years, true)) {
                $years[] = $y;
            }
        }
        rsort($years);
        return $years;
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed>|null $existing
     * @return array<string, mixed>
     */
    private function validatePayload(array $data, ?array $existing = null): array
    {
        $tipe = trim((string) ($data['tipe_tarif'] ?? ''));
        if (!in_array($tipe, self::TIPE_LIST, true)) {
            throw new InvalidArgumentException('Skema tarif harus jaldis_kota, uang_saku_kegiatan, referensi_jaldis, atau honorarium.');
        }

        $tahunRaw = isset($data['tahun_anggaran']) && $data['tahun_anggaran'] !== ''
            ? (int) $data['tahun_anggaran']
            : SppdModel::currentYearWita();
        $tahun = $this->validateTahun($tahunRaw);
        $isActive = !isset($data['is_active']) || (int) $data['is_active'] === 1 ? 1 : 0;
        $uangHarian = MasterMakModel::parseMoney($data['uang_harian'] ?? 0, 'Uang harian');

        $meta = $this->extractOptionalSbmMeta($data, $existing);

        if ($tipe === self::TIPE_JALDIS_KOTA) {
            $provinsi = trim((string) ($data['provinsi'] ?? ''));
            $kotaTujuan = trim((string) ($data['kota_tujuan'] ?? ''));
            if ($provinsi === '' || mb_strlen($provinsi) > 100) {
                throw new InvalidArgumentException('Provinsi wajib diisi untuk skema Jaldis per Kota (maksimal 100 karakter).');
            }
            if ($kotaTujuan === '' || mb_strlen($kotaTujuan) > 120) {
                throw new InvalidArgumentException('Kota tujuan wajib diisi untuk skema Jaldis per Kota (maksimal 120 karakter).');
            }

            $autoNamaTarif = $kotaTujuan . ' (' . $provinsi . ')';
            $namaTarif = trim((string) ($data['nama_tarif'] ?? ''));
            $oldAutoNama = null;
            if ($existing !== null && ($existing['tipe_tarif'] ?? '') === self::TIPE_JALDIS_KOTA) {
                $oldKota = trim((string) ($existing['kota_tujuan'] ?? ''));
                $oldProv = trim((string) ($existing['provinsi'] ?? ''));
                if ($oldKota !== '' && $oldProv !== '') {
                    $oldAutoNama = $oldKota . ' (' . $oldProv . ')';
                }
            }
            if ($namaTarif === '' || ($oldAutoNama !== null && $namaTarif === $oldAutoNama)) {
                $namaTarif = $autoNamaTarif;
            }
            if (mb_strlen($namaTarif) > 150) {
                $namaTarif = mb_substr($namaTarif, 0, 150);
            }

            $kategoriRaw = trim((string) ($data['kategori_kegiatan'] ?? 'jaldis_umum'));
            $kategori = $kategoriRaw !== '' ? $kategoriRaw : 'jaldis_umum';
            if (!in_array($kategori, SPPD_KATEGORI, true)) {
                throw new InvalidArgumentException('Kategori kegiatan tidak valid.');
            }

            $uangPenginapan = MasterMakModel::parseMoney($data['uang_penginapan'] ?? 0, 'Uang penginapan');
            $uangTransport = MasterMakModel::parseMoney($data['uang_transport'] ?? 0, 'Uang transport');

            return array_merge($meta, [
                'tipe_tarif' => self::TIPE_JALDIS_KOTA,
                'kategori_kegiatan' => $kategori,
                'nama_tarif' => $namaTarif,
                'provinsi' => $provinsi,
                'kota_tujuan' => $kotaTujuan,
                'uang_harian' => $uangHarian,
                'uang_penginapan' => $uangPenginapan,
                'uang_transport' => $uangTransport,
                'tahun_anggaran' => $tahun,
                'is_active' => $isActive,
            ]);
        }

        if ($tipe === self::TIPE_UANG_SAKU) {
            $kategori = trim((string) ($data['kategori_kegiatan'] ?? ''));
            if (!in_array($kategori, SPPD_KATEGORI, true)) {
                throw new InvalidArgumentException('Kategori kegiatan wajib dipilih untuk skema Uang Saku Kegiatan.');
            }

            $namaTarif = trim((string) ($data['nama_tarif'] ?? ''));
            if ($namaTarif === '' || mb_strlen($namaTarif) > 150) {
                throw new InvalidArgumentException('Nama tarif wajib diisi (maksimal 150 karakter).');
            }

            return array_merge($meta, [
                'tipe_tarif' => self::TIPE_UANG_SAKU,
                'kategori_kegiatan' => $kategori,
                'nama_tarif' => $namaTarif,
                'provinsi' => null,
                'kota_tujuan' => null,
                'uang_harian' => $uangHarian,
                'uang_penginapan' => 0.0,
                'uang_transport' => 0.0,
                'tahun_anggaran' => $tahun,
                'is_active' => $isActive,
            ]);
        }

        // Skema referensi_jaldis & honorarium (SBM)
        $namaTarif = trim((string) ($data['nama_tarif'] ?? ''));
        if ($namaTarif === '' || mb_strlen($namaTarif) > 150) {
            throw new InvalidArgumentException('Nama tarif wajib diisi (maksimal 150 karakter).');
        }
        $kategoriRaw = trim((string) ($data['kategori_kegiatan'] ?? 'jaldis_umum'));
        $kategori = $kategoriRaw !== '' ? $kategoriRaw : 'jaldis_umum';
        if (!in_array($kategori, SPPD_KATEGORI, true)) {
            $kategori = 'jaldis_umum';
        }
        $provRaw = trim((string) ($data['provinsi'] ?? ''));
        $kotaRaw = trim((string) ($data['kota_tujuan'] ?? ''));
        $uangPenginapan = MasterMakModel::parseMoney($data['uang_penginapan'] ?? 0, 'Uang penginapan');
        $uangTransport = MasterMakModel::parseMoney($data['uang_transport'] ?? 0, 'Uang transport');

        return array_merge($meta, [
            'tipe_tarif' => $tipe,
            'kategori_kegiatan' => $kategori,
            'nama_tarif' => $namaTarif,
            'provinsi' => $provRaw !== '' ? mb_substr($provRaw, 0, 100) : null,
            'kota_tujuan' => $kotaRaw !== '' ? mb_substr($kotaRaw, 0, 120) : null,
            'uang_harian' => $uangHarian,
            'uang_penginapan' => $uangPenginapan,
            'uang_transport' => $uangTransport,
            'tahun_anggaran' => $tahun,
            'is_active' => $isActive,
        ]);
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed>|null $existing
     * @return array{kode_sbm: ?string, kelompok_sbm: ?string, sifat_biaya: ?string, satuan: ?string, mata_uang: string, rincian_json: ?string, keterangan: ?string}
     */
    private function extractOptionalSbmMeta(array $data, ?array $existing): array
    {
        $pickStr = static function (string $key, int $maxLen) use ($data, $existing): ?string {
            if (array_key_exists($key, $data)) {
                $val = trim((string) ($data[$key] ?? ''));
                return $val !== '' ? mb_substr($val, 0, $maxLen) : null;
            }
            if ($existing !== null && array_key_exists($key, $existing)) {
                $val = trim((string) ($existing[$key] ?? ''));
                return $val !== '' ? mb_substr($val, 0, $maxLen) : null;
            }
            return null;
        };

        $sifatRaw = array_key_exists('sifat_biaya', $data)
            ? trim((string) ($data['sifat_biaya'] ?? ''))
            : trim((string) ($existing['sifat_biaya'] ?? ''));
        $sifat = in_array($sifatRaw, self::SIFAT_LIST, true) ? $sifatRaw : null;

        $mataUangRaw = array_key_exists('mata_uang', $data)
            ? strtoupper(trim((string) ($data['mata_uang'] ?? 'IDR')))
            : strtoupper(trim((string) ($existing['mata_uang'] ?? 'IDR')));
        $mataUang = in_array($mataUangRaw, self::MATA_UANG_LIST, true) ? $mataUangRaw : 'IDR';

        $rincianJson = null;
        if (array_key_exists('rincian_json', $data)) {
            $rawRincian = $data['rincian_json'];
            if (is_array($rawRincian)) {
                $rincianJson = json_encode($rawRincian, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            } elseif (is_string($rawRincian) && trim($rawRincian) !== '') {
                $decoded = json_decode($rawRincian, true);
                if (is_array($decoded)) {
                    $rincianJson = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                }
            }
        } elseif ($existing !== null && !empty($existing['rincian_json'])) {
            $rincianJson = (string) $existing['rincian_json'];
        }

        return [
            'kode_sbm' => $pickStr('kode_sbm', 40),
            'kelompok_sbm' => $pickStr('kelompok_sbm', 150),
            'sifat_biaya' => $sifat,
            'satuan' => $pickStr('satuan', 40),
            'mata_uang' => $mataUang,
            'rincian_json' => $rincianJson,
            'keterangan' => $pickStr('keterangan', 255),
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function hydrateRow(array $row): array
    {
        $row['id_sbu'] = (int) $row['id_sbu'];
        $row['uang_harian'] = (float) $row['uang_harian'];
        $row['uang_penginapan'] = (float) $row['uang_penginapan'];
        $row['uang_transport'] = (float) $row['uang_transport'];
        $row['tahun_anggaran'] = (int) $row['tahun_anggaran'];
        $row['is_active'] = (int) $row['is_active'];
        $row['mata_uang'] = !empty($row['mata_uang']) ? (string) $row['mata_uang'] : 'IDR';
        $rincian = [];
        if (!empty($row['rincian_json'])) {
            $decoded = json_decode((string) $row['rincian_json'], true);
            if (is_array($decoded)) {
                $rincian = $decoded;
            }
        }
        $row['rincian_detail'] = $rincian;
        return $row;
    }

    private function validateTahun(int $tahun): int
    {
        if ($tahun < 2000 || $tahun > 2155) {
            throw new InvalidArgumentException('Tahun anggaran harus berada pada rentang 2000–2155.');
        }
        return $tahun;
    }
}
