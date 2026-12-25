<?php
declare(strict_types=1);

final class MasterSbuModel extends Model
{
    public const TIPE_JALDIS_KOTA = 'jaldis_kota';
    public const TIPE_UANG_SAKU = 'uang_saku_kegiatan';

    public const TIPE_LIST = [
        self::TIPE_JALDIS_KOTA,
        self::TIPE_UANG_SAKU,
    ];

    public const TIPE_LABELS = [
        self::TIPE_JALDIS_KOTA => 'Jaldis per Kota',
        self::TIPE_UANG_SAKU => 'Uang Saku Kegiatan',
    ];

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

        if (isset($filters['search']) && trim((string) $filters['search']) !== '') {
            $like = '%' . trim((string) $filters['search']) . '%';
            $where[] = '(nama_tarif LIKE ? OR provinsi LIKE ? OR kota_tujuan LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql = 'SELECT id_sbu, tipe_tarif, kategori_kegiatan, nama_tarif, provinsi, kota_tujuan,
                       uang_harian, uang_penginapan, uang_transport, tahun_anggaran, is_active, created_at
                FROM master_sbu';
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY tahun_anggaran DESC, tipe_tarif ASC, kategori_kegiatan ASC, provinsi ASC, kota_tujuan ASC, nama_tarif ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        return array_map(static function (array $row): array {
            $row['id_sbu'] = (int) $row['id_sbu'];
            $row['uang_harian'] = (float) $row['uang_harian'];
            $row['uang_penginapan'] = (float) $row['uang_penginapan'];
            $row['uang_transport'] = (float) $row['uang_transport'];
            $row['tahun_anggaran'] = (int) $row['tahun_anggaran'];
            $row['is_active'] = (int) $row['is_active'];
            return $row;
        }, $rows);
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
            'SELECT id_sbu, tipe_tarif, kategori_kegiatan, nama_tarif, provinsi, kota_tujuan,
                    uang_harian, uang_penginapan, uang_transport, tahun_anggaran, is_active, created_at
             FROM master_sbu
             WHERE id_sbu = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $row['id_sbu'] = (int) $row['id_sbu'];
        $row['uang_harian'] = (float) $row['uang_harian'];
        $row['uang_penginapan'] = (float) $row['uang_penginapan'];
        $row['uang_transport'] = (float) $row['uang_transport'];
        $row['tahun_anggaran'] = (int) $row['tahun_anggaran'];
        $row['is_active'] = (int) $row['is_active'];
        return $row;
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
             (tipe_tarif, kategori_kegiatan, nama_tarif, provinsi, kota_tujuan,
              uang_harian, uang_penginapan, uang_transport, tahun_anggaran, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $clean['tipe_tarif'],
            $clean['kategori_kegiatan'],
            $clean['nama_tarif'],
            $clean['provinsi'],
            $clean['kota_tujuan'],
            $clean['uang_harian'],
            $clean['uang_penginapan'],
            $clean['uang_transport'],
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
             SET tipe_tarif = ?, kategori_kegiatan = ?, nama_tarif = ?, provinsi = ?, kota_tujuan = ?,
                 uang_harian = ?, uang_penginapan = ?, uang_transport = ?, tahun_anggaran = ?, is_active = ?
             WHERE id_sbu = ?'
        );
        $stmt->execute([
            $clean['tipe_tarif'],
            $clean['kategori_kegiatan'],
            $clean['nama_tarif'],
            $clean['provinsi'],
            $clean['kota_tujuan'],
            $clean['uang_harian'],
            $clean['uang_penginapan'],
            $clean['uang_transport'],
            $clean['tahun_anggaran'],
            $clean['is_active'],
            $id,
        ]);

        return true;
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
            throw new InvalidArgumentException('Skema tarif harus jaldis_kota atau uang_saku_kegiatan.');
        }

        $tahunRaw = isset($data['tahun_anggaran']) && $data['tahun_anggaran'] !== ''
            ? (int) $data['tahun_anggaran']
            : SppdModel::currentYearWita();
        $tahun = $this->validateTahun($tahunRaw);
        $isActive = !isset($data['is_active']) || (int) $data['is_active'] === 1 ? 1 : 0;
        $uangHarian = MasterMakModel::parseMoney($data['uang_harian'] ?? 0, 'Uang harian');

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

            return [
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
            ];
        }

        // Skema uang_saku_kegiatan
        $kategori = trim((string) ($data['kategori_kegiatan'] ?? ''));
        if (!in_array($kategori, SPPD_KATEGORI, true)) {
            throw new InvalidArgumentException('Kategori kegiatan wajib dipilih untuk skema Uang Saku Kegiatan.');
        }

        $namaTarif = trim((string) ($data['nama_tarif'] ?? ''));
        if ($namaTarif === '' || mb_strlen($namaTarif) > 150) {
            throw new InvalidArgumentException('Nama tarif wajib diisi (maksimal 150 karakter).');
        }

        return [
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
        ];
    }

    private function validateTahun(int $tahun): int
    {
        if ($tahun < 2000 || $tahun > 2155) {
            throw new InvalidArgumentException('Tahun anggaran harus berada pada rentang 2000–2155.');
        }
        return $tahun;
    }
}
