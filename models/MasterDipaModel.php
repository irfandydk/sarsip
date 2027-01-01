<?php
declare(strict_types=1);

/**
 * Multi-tahun anggaran DIPA model (tabel master_dipa).
 * Menjaga sinkronisasi mundur kolom DIPA legacy pada app_settings untuk tahun anggaran terbaru.
 */
final class MasterDipaModel extends Model
{
    private const SELECT_SQL = "
        SELECT d.*,
               ppk.nama_lengkap AS ppk_nama,
               ppk.nip AS ppk_nip,
               ppk.jabatan AS ppk_jabatan,
               bdh.nama_lengkap AS bendahara_nama,
               bdh.nip AS bendahara_nip,
               bdh.jabatan AS bendahara_jabatan
        FROM master_dipa d
        LEFT JOIN pejabat ppk ON ppk.id_pejabat = d.id_pejabat_ppk
        LEFT JOIN pejabat bdh ON bdh.id_pejabat = d.id_pejabat_bendahara";

    /**
     * @return list<array<string, mixed>>
     */
    public function all(): array
    {
        $stmt = $this->db->query(self::SELECT_SQL . ' ORDER BY d.tahun_anggaran DESC, d.id_dipa DESC');
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $stmt = $this->db->prepare(self::SELECT_SQL . ' WHERE d.id_dipa = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByYear(int $tahun): ?array
    {
        if ($tahun < 2000 || $tahun > 2100) {
            return null;
        }
        $stmt = $this->db->prepare(self::SELECT_SQL . ' WHERE d.tahun_anggaran = ? LIMIT 1');
        $stmt->execute([$tahun]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }

    /**
     * @return list<int>
     */
    public function tahunList(): array
    {
        $rows = $this->db->query('SELECT tahun_anggaran FROM master_dipa ORDER BY tahun_anggaran DESC')->fetchAll(PDO::FETCH_COLUMN);
        $out = [];
        foreach ($rows ?: [] as $y) {
            $yi = (int) $y;
            if ($yi >= 2000 && $yi <= 2100) {
                $out[] = $yi;
            }
        }
        return $out;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $clean = $this->normalizePayload($data, null);

        $chk = $this->db->prepare('SELECT COUNT(*) FROM master_dipa WHERE tahun_anggaran = ?');
        $chk->execute([$clean['tahun_anggaran']]);
        if ((int) $chk->fetchColumn() > 0) {
            throw new RuntimeException("Data DIPA untuk Tahun Anggaran {$clean['tahun_anggaran']} sudah terdaftar.");
        }

        $stmt = $this->db->prepare(
            'INSERT INTO master_dipa (
                tahun_anggaran, kode_satker, nomor_dipa, tgl_dipa, revisi_ke,
                id_pejabat_ppk, id_pejabat_bendahara,
                sptjm_kode_klas, sptjm_start_urut,
                spd_kode_prefix, spd_kode_klas, spd_start_urut,
                keterangan, is_active
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $clean['tahun_anggaran'],
            $clean['kode_satker'],
            $clean['nomor_dipa'],
            $clean['tgl_dipa'],
            $clean['revisi_ke'],
            $clean['id_pejabat_ppk'],
            $clean['id_pejabat_bendahara'],
            $clean['sptjm_kode_klas'],
            $clean['sptjm_start_urut'],
            $clean['spd_kode_prefix'],
            $clean['spd_kode_klas'],
            $clean['spd_start_urut'],
            $clean['keterangan'],
            $clean['is_active'],
        ]);

        $newId = (int) $this->db->lastInsertId();
        $this->syncLatestToAppSettings();
        return $newId;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        $existing = $this->find($id);
        if ($existing === null) {
            throw new InvalidArgumentException('Data DIPA tidak ditemukan.');
        }

        $clean = $this->normalizePayload($data, $existing);

        $chk = $this->db->prepare('SELECT COUNT(*) FROM master_dipa WHERE tahun_anggaran = ? AND id_dipa <> ?');
        $chk->execute([$clean['tahun_anggaran'], $id]);
        if ((int) $chk->fetchColumn() > 0) {
            throw new RuntimeException("Data DIPA untuk Tahun Anggaran {$clean['tahun_anggaran']} sudah digunakan baris lain.");
        }

        $stmt = $this->db->prepare(
            'UPDATE master_dipa SET
                tahun_anggaran = ?,
                kode_satker = ?,
                nomor_dipa = ?,
                tgl_dipa = ?,
                revisi_ke = ?,
                id_pejabat_ppk = ?,
                id_pejabat_bendahara = ?,
                sptjm_kode_klas = ?,
                sptjm_start_urut = ?,
                spd_kode_prefix = ?,
                spd_kode_klas = ?,
                spd_start_urut = ?,
                keterangan = ?,
                is_active = ?
             WHERE id_dipa = ?'
        );
        $ok = $stmt->execute([
            $clean['tahun_anggaran'],
            $clean['kode_satker'],
            $clean['nomor_dipa'],
            $clean['tgl_dipa'],
            $clean['revisi_ke'],
            $clean['id_pejabat_ppk'],
            $clean['id_pejabat_bendahara'],
            $clean['sptjm_kode_klas'],
            $clean['sptjm_start_urut'],
            $clean['spd_kode_prefix'],
            $clean['spd_kode_klas'],
            $clean['spd_start_urut'],
            $clean['keterangan'],
            $clean['is_active'],
            $id,
        ]);

        $this->syncLatestToAppSettings();
        return $ok;
    }

    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $stmt = $this->db->prepare('DELETE FROM master_dipa WHERE id_dipa = ?');
        $ok = $stmt->execute([$id]);
        if ($ok) {
            $this->syncLatestToAppSettings();
        }
        return $ok;
    }

    /**
     * Sinkronkan baris DIPA aktif terbaru (tahun_anggaran terbesar) kembali ke kolom legacy app_settings
     * agar kompatibel penuh dengan query lama yang belum mengirim tahun.
     */
    public function syncLatestToAppSettings(): void
    {
        $row = $this->db->query(
            'SELECT * FROM master_dipa ORDER BY is_active DESC, tahun_anggaran DESC, id_dipa DESC LIMIT 1'
        )->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            return;
        }

        $settingId = (int) ($this->db->query('SELECT id FROM app_settings ORDER BY id ASC LIMIT 1')->fetchColumn() ?: 0);
        if ($settingId <= 0) {
            return;
        }

        $upd = $this->db->prepare(
            'UPDATE app_settings SET
                kode_satker = ?,
                nomor_dipa = ?,
                tgl_dipa = ?,
                id_pejabat_ppk = ?,
                id_pejabat_bendahara = ?,
                sptjm_kode_klas = ?,
                sptjm_start_urut = ?,
                spd_kode_prefix = ?,
                spd_kode_klas = ?,
                spd_start_urut = ?
             WHERE id = ?'
        );
        $upd->execute([
            $row['kode_satker'],
            $row['nomor_dipa'],
            $row['tgl_dipa'],
            $row['id_pejabat_ppk'],
            $row['id_pejabat_bendahara'],
            $row['sptjm_kode_klas'],
            max(1, (int) $row['sptjm_start_urut']),
            $row['spd_kode_prefix'],
            $row['spd_kode_klas'],
            max(1, (int) $row['spd_start_urut']),
            $settingId,
        ]);
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed>|null $existing
     * @return array<string, mixed>
     */
    private function normalizePayload(array $data, ?array $existing): array
    {
        $tahun = (int) ($data['tahun_anggaran'] ?? ($existing['tahun_anggaran'] ?? date('Y')));
        if ($tahun < 2000 || $tahun > 2100) {
            throw new InvalidArgumentException('Tahun Anggaran harus antara 2000 dan 2100.');
        }

        $kodeSatker = trim((string) ($data['kode_satker'] ?? ($existing['kode_satker'] ?? '')));
        $nomorDipa = trim((string) ($data['nomor_dipa'] ?? ($existing['nomor_dipa'] ?? '')));
        if ($nomorDipa === '') {
            throw new InvalidArgumentException('Nomor DIPA wajib diisi.');
        }

        $tglDipa = trim((string) ($data['tgl_dipa'] ?? ($existing['tgl_dipa'] ?? '')));
        if ($tglDipa !== '') {
            $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $tglDipa);
            if ($dt === false || $dt->format('Y-m-d') !== $tglDipa) {
                throw new InvalidArgumentException('Format tanggal DIPA harus YYYY-MM-DD.');
            }
        } else {
            $tglDipa = null;
        }

        $revisiKe = max(0, min(255, (int) ($data['revisi_ke'] ?? ($existing['revisi_ke'] ?? 0))));
        $ppkId = $this->validatePejabatFk($data['id_pejabat_ppk'] ?? ($existing['id_pejabat_ppk'] ?? null), 'PPK');
        $bendId = $this->validatePejabatFk($data['id_pejabat_bendahara'] ?? ($existing['id_pejabat_bendahara'] ?? null), 'Bendahara Pengeluaran');

        $sptjmKlas = strtoupper(trim((string) ($data['sptjm_kode_klas'] ?? ($existing['sptjm_kode_klas'] ?? 'KU.006'))));
        if ($sptjmKlas === '') {
            $sptjmKlas = 'KU.006';
        }
        $sptjmStart = max(1, (int) ($data['sptjm_start_urut'] ?? ($existing['sptjm_start_urut'] ?? 1)));

        $spdPrefix = strtoupper(trim((string) ($data['spd_kode_prefix'] ?? ($existing['spd_kode_prefix'] ?? 'SPD'))));
        if ($spdPrefix === '') {
            $spdPrefix = 'SPD';
        }
        $spdKlas = strtoupper(trim((string) ($data['spd_kode_klas'] ?? ($existing['spd_kode_klas'] ?? ''))));
        $spdStart = max(1, (int) ($data['spd_start_urut'] ?? ($existing['spd_start_urut'] ?? 1)));

        $keterangan = trim((string) ($data['keterangan'] ?? ($existing['keterangan'] ?? '')));
        $rawActive = $data['is_active'] ?? ($existing['is_active'] ?? 1);
        $isActive = ($rawActive === '0' || $rawActive === 0 || $rawActive === false || $rawActive === 'no') ? 0 : 1;

        return [
            'tahun_anggaran' => $tahun,
            'kode_satker' => $kodeSatker !== '' ? $kodeSatker : null,
            'nomor_dipa' => $nomorDipa,
            'tgl_dipa' => $tglDipa,
            'revisi_ke' => $revisiKe,
            'id_pejabat_ppk' => $ppkId,
            'id_pejabat_bendahara' => $bendId,
            'sptjm_kode_klas' => $sptjmKlas,
            'sptjm_start_urut' => $sptjmStart,
            'spd_kode_prefix' => $spdPrefix,
            'spd_kode_klas' => $spdKlas,
            'spd_start_urut' => $spdStart,
            'keterangan' => $keterangan !== '' ? $keterangan : null,
            'is_active' => $isActive,
        ];
    }

    private function validatePejabatFk(mixed $raw, string $label): ?int
    {
        if ($raw === null || $raw === '' || (int) $raw <= 0) {
            return null;
        }
        $id = (int) $raw;
        $chk = $this->db->prepare('SELECT id_pejabat FROM pejabat WHERE id_pejabat = ? LIMIT 1');
        $chk->execute([$id]);
        if ($chk->fetchColumn() === false) {
            throw new InvalidArgumentException("Pejabat default {$label} tidak ditemukan.");
        }
        return $id;
    }
}
