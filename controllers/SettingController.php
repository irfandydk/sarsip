<?php
declare(strict_types=1);

final class SettingController extends Controller
{
    public function index(): void
    {
        AuthHelper::requireRoles(['administrator']);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $pejabatList = (new PejabatModel($pdo))->all(false);
        $rawTab = strtolower(trim((string) ($_GET['tab'] ?? 'identitas')));
        $activeTab = in_array($rawTab, ['identitas', 'keuangan', 'arsip'], true) ? $rawTab : 'identitas';

        $signatoryMap = [];
        $sigIds = array_values(array_unique(array_filter([
            $settings['arsip_ttd_menyetujui_pegawai_id'] ?? null,
            $settings['arsip_ttd_petugas_pegawai_id'] ?? null,
            $settings['arsip_ttd_mengetahui_pegawai_id'] ?? null,
        ], static fn (mixed $v): bool => $v !== null && (int) $v > 0)));
        if ($sigIds !== []) {
            $in = implode(',', array_fill(0, count($sigIds), '?'));
            $pStmt = $pdo->prepare(
                "SELECT id_pegawai, nama_lengkap, nip, pangkat_golongan, jabatan, unit_kerja
                 FROM pegawai WHERE id_pegawai IN ({$in})"
            );
            $pStmt->execute(array_map('intval', $sigIds));
            foreach ($pStmt->fetchAll(PDO::FETCH_ASSOC) as $pRow) {
                $signatoryMap[(int) $pRow['id_pegawai']] = $pRow;
            }
        }

        $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
        $hasLogo = false;
        foreach (['logo', 'logo_path'] as $col) {
            $cand = trim((string) ($settings[$col] ?? ''));
            if ($cand !== '' && basename($cand) === $cand && is_file($root . '/assets/' . $cand)) {
                $hasLogo = true;
                break;
            }
        }
        $this->render('admin/pengaturan', [
            'pageTitle' => 'Pengaturan & DIPA — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Pengaturan Sistem & DIPA',
            'breadcrumb' => 'Sistem / Identitas Instansi, Keuangan & Kearsipan',
            'settings' => $settings,
            'pejabatList' => $pejabatList,
            'signatoryMap' => $signatoryMap,
            'activeTab' => $activeTab,
            'hasLogo' => $hasLogo,
        ], 'app');
    }

    /**
     * Validate and persist settings (supports partial updates cleanly for tests & tabbed forms).
     *
     * @param array<string, mixed> $input
     * @param array<string, mixed>|null $files
     * @return array{ok: bool, message: string}
     */
    public function saveSettings(array $input, ?array $files = null): array
    {
        $pdo = Database::pdo();
        $settingModel = new AppSettingModel($pdo);
        $current = $settingModel->get();

        $allowedTextFields = [
            'nama_aplikasi',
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

        $data = [];
        foreach ($allowedTextFields as $field) {
            if (array_key_exists($field, $input)) {
                $data[$field] = $input[$field];
            }
        }

        if (array_key_exists('email_instansi', $data)) {
            $email = trim((string) $data['email_instansi']);
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                return ['ok' => false, 'message' => 'Format email instansi tidak valid.'];
            }
        }

        if (array_key_exists('tgl_dipa', $data)) {
            $tgl = trim((string) ($data['tgl_dipa'] ?? ''));
            if ($tgl !== '' && !self::isValidIsoDate($tgl)) {
                return ['ok' => false, 'message' => 'Format tanggal DIPA tidak valid (gunakan YYYY-MM-DD).'];
            }
            $data['tgl_dipa'] = $tgl === '' ? null : $tgl;
        }

        if (array_key_exists('sptjm_start_urut', $data)) {
            $urut = (int) $data['sptjm_start_urut'];
            if ($urut < 1) {
                return ['ok' => false, 'message' => 'Nomor awal SPTJM minimal bernilai 1.'];
            }
            $data['sptjm_start_urut'] = $urut;
        }

        if (array_key_exists('kode_unit_pencipta', $data)) {
            $kode = strtoupper(trim((string) $data['kode_unit_pencipta']));
            $data['kode_unit_pencipta'] = $kode !== '' ? $kode : 'SARKDI';
        }

        if (array_key_exists('sptjm_kode_klas', $data)) {
            $klas = strtoupper(trim((string) $data['sptjm_kode_klas']));
            $data['sptjm_kode_klas'] = $klas !== '' ? $klas : 'KU.006';
        }

        if (array_key_exists('spd_kode_prefix', $data)) {
            $prefix = strtoupper(trim((string) $data['spd_kode_prefix']));
            $data['spd_kode_prefix'] = $prefix !== '' ? $prefix : 'SPD';
        }

        if (array_key_exists('spd_kode_klas', $data)) {
            $data['spd_kode_klas'] = strtoupper(trim((string) $data['spd_kode_klas']));
        }

        if (array_key_exists('spd_start_urut', $data)) {
            $urut = (int) $data['spd_start_urut'];
            if ($urut < 1) {
                return ['ok' => false, 'message' => 'Nomor awal SPD minimal bernilai 1.'];
            }
            $data['spd_start_urut'] = $urut;
        }

        $pejabatModel = new PejabatModel($pdo);
        foreach (['id_pejabat_ppk' => 'PPK', 'id_pejabat_bendahara' => 'Bendahara Pengeluaran'] as $fk => $label) {
            if (!array_key_exists($fk, $data)) {
                continue;
            }
            $rawId = $data[$fk];
            if ($rawId === null || $rawId === '' || (int) $rawId <= 0) {
                $data[$fk] = null;
                continue;
            }
            $pejabatId = (int) $rawId;
            if ($pejabatModel->find($pejabatId) === null) {
                return ['ok' => false, 'message' => "Pejabat default {$label} tidak ditemukan."];
            }
            $data[$fk] = $pejabatId;
        }

        $sigFields = [
            'arsip_ttd_menyetujui_pegawai_id' => 'Menyetujui (Kasubag Umum)',
            'arsip_ttd_petugas_pegawai_id' => 'Petugas Arsip',
            'arsip_ttd_mengetahui_pegawai_id' => 'Mengetahui (Kepala Kantor)',
        ];
        $pegChkStmt = $pdo->prepare('SELECT id_pegawai FROM pegawai WHERE id_pegawai = ? LIMIT 1');
        foreach ($sigFields as $fk => $label) {
            if (!array_key_exists($fk, $data)) {
                continue;
            }
            $rawId = $data[$fk];
            if ($rawId === null || $rawId === '' || (int) $rawId <= 0) {
                $data[$fk] = null;
                continue;
            }
            $pegId = (int) $rawId;
            $pegChkStmt->execute([$pegId]);
            if ($pegChkStmt->fetchColumn() === false) {
                return ['ok' => false, 'message' => "Pegawai penandatangan default {$label} tidak ditemukan."];
            }
            $data[$fk] = $pegId;
        }

        foreach (['aski_jumlah_arsiparis' => 'Jumlah Arsiparis', 'aski_jumlah_pengelola' => 'Jumlah Pengelola Arsip'] as $cntCol => $cntLabel) {
            if (!array_key_exists($cntCol, $data)) {
                continue;
            }
            $rawVal = trim((string) ($data[$cntCol] ?? ''));
            if ($rawVal === '') {
                $data[$cntCol] = 0;
                continue;
            }
            if (!ctype_digit($rawVal)) {
                return ['ok' => false, 'message' => "{$cntLabel} harus berupa bilangan bulat non-negatif."];
            }
            $num = (int) $rawVal;
            if ($num < 0 || $num > 65535) {
                return ['ok' => false, 'message' => "{$cntLabel} harus bernilai antara 0 hingga 65535."];
            }
            $data[$cntCol] = $num;
        }

        $uploadedNew = [];
        $replacedOld = [];
        $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
        $assetsDir = $root . '/assets';

        if (is_array($files)) {
            try {
                if (isset($files['logo']) && (int) ($files['logo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $newLogo = $this->storeAssetViaUploadHelper($files['logo'], $assetsDir);
                    $uploadedNew[] = $newLogo;
                    $data['logo'] = $newLogo;
                    $data['logo_path'] = $newLogo;
                    foreach (['logo', 'logo_path'] as $col) {
                        $old = trim((string) ($current[$col] ?? ''));
                        if ($old !== '' && $old !== $newLogo && $old !== 'default_logo.png') {
                            $replacedOld[] = $old;
                        }
                    }
                }
            } catch (RuntimeException $e) {
                foreach ($uploadedNew as $fname) {
                    UploadHelper::deleteSafe($assetsDir, $fname);
                }
                return ['ok' => false, 'message' => $e->getMessage()];
            }
        }

        if ($data === []) {
            return ['ok' => true, 'message' => 'Tidak ada perubahan pengaturan.'];
        }

        try {
            $settingModel->update($data);
        } catch (Throwable $e) {
            foreach ($uploadedNew as $fname) {
                UploadHelper::deleteSafe($assetsDir, $fname);
            }
            return ['ok' => false, 'message' => 'Gagal menyimpan pengaturan ke database.'];
        }

        foreach (array_unique($replacedOld) as $oldFile) {
            UploadHelper::deleteSafe($assetsDir, $oldFile);
        }

        return ['ok' => true, 'message' => 'Pengaturan berhasil disimpan.'];
    }

    public function update(): void
    {
        AuthHelper::requireRoles(['administrator']);
        CsrfHelper::requireValid();

        $rawTab = strtolower(trim((string) ($_POST['tab'] ?? 'identitas')));
        $tab = in_array($rawTab, ['identitas', 'keuangan', 'arsip'], true) ? $rawTab : 'identitas';
        $result = $this->saveSettings($_POST, $_FILES);

        if ($result['ok']) {
            $this->flash('success', $result['message'], 'Tersimpan');
        } else {
            $this->flash('error', $result['message'], 'Gagal Menyimpan');
        }

        $this->redirect(AppUrlHelper::url('?page=pengaturan&tab=' . $tab));
    }

    /**
     * Validate upload strictly via UploadHelper::store() (MIME finfo, ext allowlist, size limit, random name),
     * then relocate into assets/ so FileViewController scope=asset serves it safely without exposing uploads/.
     *
     * @param array<string, mixed> $file
     */
    private function storeAssetViaUploadHelper(array $file, string $assetsDir): string
    {
        $filename = UploadHelper::store(
            $file,
            'asset_tmp',
            ['png', 'jpg', 'jpeg', 'webp'],
            ['image/png', 'image/jpeg', 'image/webp'],
            2 * 1024 * 1024
        );

        $tmpDir = UPLOADS_DIR . '/asset_tmp';
        $src = $tmpDir . DIRECTORY_SEPARATOR . $filename;
        $dst = rtrim($assetsDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;

        if (!rename($src, $dst)) {
            @unlink($src);
            @rmdir($tmpDir);
            throw new RuntimeException('Gagal memindahkan berkas aset ke direktori assets.');
        }

        @chmod($dst, 0644);
        @rmdir($tmpDir);
        return $filename;
    }

    private static function isValidIsoDate(string $date): bool
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            return false;
        }
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $date);
        return $dt !== false && $dt->format('Y-m-d') === $date;
    }
}
