<?php
declare(strict_types=1);

final class AppSettingModel extends Model
{
    private const ALLOWED_COLUMNS = [
        'logo_path',
        'nama_aplikasi',
        'logo',
        'kop_surat',
        'nama_instansi',
        'nama_unit_kerja',
        'kop_judul_baris_1',
        'kop_judul_baris_2',
        'kop_judul_baris_3',
        'alamat_instansi',
        'kop_alamat_baris_1',
        'kop_alamat_baris_2',
        'website_instansi',
        'email_instansi',
        'telepon_instansi',
        'fax_instansi',
        'emergency_telp',
        'emergency_fax',
        'nama_pimpinan',
        'nip_pimpinan',
        'jabatan_pimpinan',
        'kode_unit_pencipta',
        'kota_instansi',
        'kode_satker',
        'tgl_dipa',
        'nomor_dipa',
        'id_pejabat_ppk',
        'id_pejabat_bendahara',
        'sptjm_kode_klas',
        'sptjm_start_urut',
        'spd_kode_prefix',
        'spd_kode_klas',
        'spd_start_urut',
        'arsip_pencipta',
        'arsip_substansi',
        'arsip_ttd_menyetujui_pegawai_id',
        'arsip_ttd_petugas_pegawai_id',
        'arsip_ttd_petugas_jabatan',
        'arsip_ttd_mengetahui_pegawai_id',
        'aski_jumlah_arsiparis',
        'aski_jumlah_pengelola',
        'aski_narahubung_nama',
        'aski_narahubung_hp',
        'aski_arsip_vital_ket',
        'aski_arsip_terjaga_ket',
        'aski_naskah_khas_ket',
    ];

    /**
     * @return array<string, mixed>
     */
    public function get(): array
    {
        $defaults = [
            'id' => 1,
            'logo_path' => '',
            'nama_aplikasi' => APP_NAME_DEFAULT,
            'logo' => '',
            'kop_surat' => '',
            'nama_instansi' => 'Badan Nasional Pencarian dan Pertolongan',
            'nama_unit_kerja' => 'Kantor Pencarian dan Pertolongan Kelas A Kendari',
            'kop_judul_baris_1' => 'BADAN NASIONAL PENCARIAN DAN PERTOLONGAN',
            'kop_judul_baris_2' => 'KANTOR PENCARIAN DAN PERTOLONGAN',
            'kop_judul_baris_3' => 'KENDARI',
            'alamat_instansi' => '',
            'kop_alamat_baris_1' => 'Jl. Kapten Pierre Tendean No. 91',
            'kop_alamat_baris_2' => 'Kec. Baruga Kota Kendari 93116',
            'website_instansi' => 'http://www.basarnas.go.id',
            'email_instansi' => '',
            'telepon_instansi' => '',
            'fax_instansi' => '(0401) 3196558',
            'emergency_telp' => '115',
            'emergency_fax' => '-',
            'nama_pimpinan' => '',
            'nip_pimpinan' => '',
            'jabatan_pimpinan' => '',
            'kode_unit_pencipta' => 'SARKDI',
            'kota_instansi' => 'Kendari',
            'kode_satker' => '614816',
            'tgl_dipa' => null,
            'nomor_dipa' => '',
            'id_pejabat_ppk' => null,
            'id_pejabat_bendahara' => null,
            'sptjm_kode_klas' => 'KU.006',
            'sptjm_start_urut' => 1,
            'spd_kode_prefix' => 'SPD',
            'spd_kode_klas' => 'KU.01.03',
            'spd_start_urut' => 1,
            'arsip_pencipta' => 'TU Kantor Pencarian dan Pertolongan Kelas A Kendari',
            'arsip_substansi' => 'Administrasi',
            'arsip_ttd_menyetujui_pegawai_id' => null,
            'arsip_ttd_petugas_pegawai_id' => null,
            'arsip_ttd_petugas_jabatan' => 'Pengelola Arsip',
            'arsip_ttd_mengetahui_pegawai_id' => null,
            'aski_jumlah_arsiparis' => 0,
            'aski_jumlah_pengelola' => 0,
            'aski_narahubung_nama' => '',
            'aski_narahubung_hp' => '',
            'aski_arsip_vital_ket' => '',
            'aski_arsip_terjaga_ket' => '-',
            'aski_naskah_khas_ket' => '',
        ];

        $stmt = $this->db->query('SELECT * FROM app_settings ORDER BY id ASC LIMIT 1');
        $row = $stmt->fetch();
        if (!is_array($row)) {
            return $defaults;
        }

        $merged = array_merge($defaults, $row);
        foreach ([
            'aski_narahubung_nama',
            'aski_narahubung_hp',
            'aski_arsip_vital_ket',
            'aski_arsip_terjaga_ket',
            'aski_naskah_khas_ket',
        ] as $nullableTextCol) {
            if ($merged[$nullableTextCol] === null) {
                $merged[$nullableTextCol] = $defaults[$nullableTextCol];
            }
        }
        foreach ([
            'arsip_ttd_menyetujui_pegawai_id',
            'arsip_ttd_petugas_pegawai_id',
            'arsip_ttd_mengetahui_pegawai_id',
        ] as $nullableIntCol) {
            $merged[$nullableIntCol] = ($merged[$nullableIntCol] === null || $merged[$nullableIntCol] === '' || (int) $merged[$nullableIntCol] <= 0)
                ? null
                : (int) $merged[$nullableIntCol];
        }
        $merged['aski_jumlah_arsiparis'] = max(0, (int) ($merged['aski_jumlah_arsiparis'] ?? 0));
        $merged['aski_jumlah_pengelola'] = max(0, (int) ($merged['aski_jumlah_pengelola'] ?? 0));

        return $merged;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(array $data): bool
    {
        $sets = [];
        $params = [];

        foreach (self::ALLOWED_COLUMNS as $col) {
            if (!array_key_exists($col, $data)) {
                continue;
            }
            $val = $data[$col];
            if (in_array($col, [
                'id_pejabat_ppk',
                'id_pejabat_bendahara',
                'arsip_ttd_menyetujui_pegawai_id',
                'arsip_ttd_petugas_pegawai_id',
                'arsip_ttd_mengetahui_pegawai_id',
            ], true)) {
                $val = ($val === null || $val === '' || (int) $val <= 0) ? null : (int) $val;
            } elseif (in_array($col, ['aski_jumlah_arsiparis', 'aski_jumlah_pengelola'], true)) {
                $val = ($val === null || $val === '') ? 0 : max(0, (int) $val);
            } elseif ($col === 'sptjm_start_urut' || $col === 'spd_start_urut') {
                $val = max(1, (int) $val);
            } elseif ($col === 'tgl_dipa') {
                $s = trim((string) ($val ?? ''));
                $val = $s === '' ? null : $s;
            } else {
                $val = trim((string) ($val ?? ''));
            }
            $sets[] = "`{$col}` = ?";
            $params[] = $val;
        }

        if ($sets === []) {
            return false;
        }

        $existingId = (int) ($this->db->query('SELECT id FROM app_settings ORDER BY id ASC LIMIT 1')->fetchColumn() ?: 0);
        if ($existingId <= 0) {
            $cols = array_map(static fn (string $s): string => explode(' = ', $s)[0], $sets);
            $placeholders = implode(', ', array_fill(0, count($cols), '?'));
            $stmt = $this->db->prepare('INSERT INTO app_settings (' . implode(', ', $cols) . ') VALUES (' . $placeholders . ')');
            return $stmt->execute($params);
        }

        $params[] = $existingId;
        $stmt = $this->db->prepare('UPDATE app_settings SET ' . implode(', ', $sets) . ' WHERE id = ?');
        return $stmt->execute($params);
    }
}
