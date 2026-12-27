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
        $activeTab = (($_GET['tab'] ?? 'identitas') === 'keuangan') ? 'keuangan' : 'identitas';

        $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
        $hasLogo = false;
        foreach (['logo', 'logo_path'] as $col) {
            $cand = trim((string) ($settings[$col] ?? ''));
            if ($cand !== '' && basename($cand) === $cand && is_file($root . '/assets/' . $cand)) {
                $hasLogo = true;
                break;
            }
        }
        $kopCand = trim((string) ($settings['kop_surat'] ?? ''));
        $hasKop = ($kopCand !== '' && basename($kopCand) === $kopCand && is_file($root . '/assets/' . $kopCand));

        $this->render('admin/pengaturan', [
            'pageTitle' => 'Pengaturan & DIPA — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Pengaturan Sistem & DIPA',
            'breadcrumb' => 'Sistem / Identitas Instansi, Keuangan & Penomoran',
            'settings' => $settings,
            'pejabatList' => $pejabatList,
            'activeTab' => $activeTab,
            'hasLogo' => $hasLogo,
            'hasKop' => $hasKop,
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

                if (isset($files['kop_surat']) && (int) ($files['kop_surat']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $newKop = $this->storeAssetViaUploadHelper($files['kop_surat'], $assetsDir);
                    $uploadedNew[] = $newKop;
                    $data['kop_surat'] = $newKop;
                    $oldKop = trim((string) ($current['kop_surat'] ?? ''));
                    if ($oldKop !== '' && $oldKop !== $newKop) {
                        $replacedOld[] = $oldKop;
                    }
                }
            } catch (RuntimeException $e) {
                foreach ($uploadedNew as $fname) {
                    $this->deleteSafeAssetFile($assetsDir, $fname);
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
                $this->deleteSafeAssetFile($assetsDir, $fname);
            }
            return ['ok' => false, 'message' => 'Gagal menyimpan pengaturan ke database.'];
        }

        foreach (array_unique($replacedOld) as $oldFile) {
            $this->deleteSafeAssetFile($assetsDir, $oldFile);
        }

        return ['ok' => true, 'message' => 'Pengaturan berhasil disimpan.'];
    }

    public function update(): void
    {
        AuthHelper::requireRoles(['administrator']);
        CsrfHelper::requireValid();

        $tab = (($_POST['tab'] ?? 'identitas') === 'keuangan') ? 'keuangan' : 'identitas';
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

    private function deleteSafeAssetFile(string $assetsDir, string $filename): void
    {
        if (
            $filename === ''
            || basename($filename) !== $filename
            || str_contains($filename, '..')
            || str_starts_with($filename, '.')
        ) {
            return;
        }
        $base = realpath($assetsDir);
        if ($base === false) {
            return;
        }
        $target = realpath($base . DIRECTORY_SEPARATOR . $filename);
        if ($target !== false && is_file($target) && str_starts_with($target, rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
            @unlink($target);
        }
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
