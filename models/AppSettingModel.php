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
        'ai_active_provider',
        'gemini_api_key',
        'gemini_model',
        'deepseek_api_key',
        'deepseek_model',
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
            'ai_active_provider' => 'gemini',
            'gemini_api_key' => '',
            'gemini_model' => 'gemini-3.8-flash',
            'deepseek_api_key' => '',
            'deepseek_model' => 'deepseek-chat',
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

        // Pejabat Satker aktif (KPA / Kepala Kantor) menjadi sumber utama Pimpinan;
        // fallback ke kolom legacy app_settings hanya bila belum ada pejabat aktif yang cocok.
        try {
            $pStmt = $this->db->query(
                "SELECT COALESCE(NULLIF(pg.nama_lengkap, ''), p.nama_lengkap) AS nama_lengkap,
                        COALESCE(NULLIF(pg.nip, ''), p.nip) AS nip,
                        COALESCE(NULLIF(pg.jabatan, ''), p.jabatan) AS jabatan
                 FROM pejabat p
                 LEFT JOIN pegawai pg ON pg.id_pegawai = p.id_pegawai
                 WHERE p.is_active = 'yes'
                   AND (
                       p.jabatan_pengelola_keuangan = 'Kuasa Pengguna Anggaran'
                       OR p.jabatan LIKE '%Kepala Kantor%'
                   )
                 ORDER BY (p.jabatan_pengelola_keuangan = 'Kuasa Pengguna Anggaran') DESC, p.id_pejabat ASC
                 LIMIT 1"
            );
            $pRow = $pStmt ? $pStmt->fetch(PDO::FETCH_ASSOC) : false;
            if (is_array($pRow)) {
                $pNama = trim((string) ($pRow['nama_lengkap'] ?? ''));
                $pNip = trim((string) ($pRow['nip'] ?? ''));
                $pJab = trim((string) ($pRow['jabatan'] ?? ''));
                if ($pNama !== '') {
                    $merged['nama_pimpinan'] = $pNama;
                }
                if ($pNip !== '') {
                    $merged['nip_pimpinan'] = $pNip;
                }
                if ($pJab !== '') {
                    $merged['jabatan_pimpinan'] = $pJab;
                }
            }
        } catch (Throwable) {
            // Keep legacy app_settings fallback safely if pejabat table is unavailable.
        }

        return $merged;
    }

    /**
     * Ambil pengaturan aplikasi dengan overlay konfigurasi DIPA/SPTJM/SPD dari master_dipa untuk tahun anggaran tertentu.
     *
     * @return array<string, mixed>
     */
    public function getForYear(int $tahun): array
    {
        $settings = $this->get();
        if ($tahun < 2000 || $tahun > 2100) {
            return $settings;
        }
        try {
            $stmt = $this->db->prepare('SELECT * FROM master_dipa WHERE tahun_anggaran = ? LIMIT 1');
            $stmt->execute([$tahun]);
            $dipa = $stmt->fetch(PDO::FETCH_ASSOC);
            if (is_array($dipa)) {
                $settings['kode_satker'] = (string) ($dipa['kode_satker'] ?? $settings['kode_satker']);
                $settings['nomor_dipa'] = (string) ($dipa['nomor_dipa'] ?? $settings['nomor_dipa']);
                $settings['tgl_dipa'] = $dipa['tgl_dipa'] ?? $settings['tgl_dipa'];
                $settings['id_pejabat_ppk'] = $dipa['id_pejabat_ppk'] ?? $settings['id_pejabat_ppk'];
                $settings['id_pejabat_bendahara'] = $dipa['id_pejabat_bendahara'] ?? $settings['id_pejabat_bendahara'];
                $settings['sptjm_kode_klas'] = (string) ($dipa['sptjm_kode_klas'] ?? $settings['sptjm_kode_klas']);
                $settings['sptjm_start_urut'] = max(1, (int) ($dipa['sptjm_start_urut'] ?? $settings['sptjm_start_urut']));
                $settings['spd_kode_prefix'] = (string) ($dipa['spd_kode_prefix'] ?? $settings['spd_kode_prefix']);
                $settings['spd_kode_klas'] = (string) ($dipa['spd_kode_klas'] ?? $settings['spd_kode_klas']);
                $settings['spd_start_urut'] = max(1, (int) ($dipa['spd_start_urut'] ?? $settings['spd_start_urut']));
                $settings['dipa_tahun_anggaran'] = (int) $dipa['tahun_anggaran'];
                $settings['dipa_revisi_ke'] = (int) ($dipa['revisi_ke'] ?? 0);
                $settings['dipa_id'] = (int) ($dipa['id_dipa'] ?? 0);
            }
        } catch (Throwable) {
            // Fallback gracefully to app_settings legacy columns
        }
        return $settings;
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
