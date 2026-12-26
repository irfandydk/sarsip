<?php
declare(strict_types=1);

final class ProfileController extends Controller
{
    public function index(): void
    {
        AuthHelper::requireRoles(ROLES);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $userModel = new UserModel($pdo);
        $profile = $userModel->find(AuthHelper::id());

        if ($profile === null) {
            AuthHelper::logout();
            $this->redirect(AppUrlHelper::url('?page=login'));
        }

        $this->render('admin/profil', [
            'pageTitle' => 'Profil Saya — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Profil Saya',
            'breadcrumb' => 'Sistem / Profil & Keamanan Akun',
            'settings' => $settings,
            'profile' => $profile,
        ], 'app');
    }

    public function update(): void
    {
        AuthHelper::requireRoles(ROLES);
        CsrfHelper::requireValid();

        $userId = AuthHelper::id();
        $pdo = Database::pdo();
        $userModel = new UserModel($pdo);
        $current = $userModel->find($userId);

        if ($current === null) {
            $this->flash('error', 'Data akun tidak ditemukan.', 'Gagal');
            $this->redirect(AppUrlHelper::url('?page=profil'));
        }

        $nama = trim((string) ($_POST['nama_lengkap'] ?? ''));
        $nip = trim((string) ($_POST['nip'] ?? ''));
        $jabatan = trim((string) ($_POST['jabatan'] ?? ''));
        $noHp = trim((string) ($_POST['no_hp'] ?? ''));

        if ($nama === '') {
            $this->flash('error', 'Nama lengkap wajib diisi.', 'Validasi Gagal');
            $this->redirect(AppUrlHelper::url('?page=profil'));
        }

        $updateData = [
            'nama_lengkap' => $nama,
            'nip' => $nip,
            'jabatan' => $jabatan,
            'no_hp' => $noHp,
        ];

        $oldFoto = (string) ($current['foto_path'] ?? '');
        $newFoto = null;

        if (isset($_FILES['foto']) && (int) ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $newFoto = UploadHelper::store(
                    $_FILES['foto'],
                    'profil',
                    ['jpg', 'jpeg', 'png', 'webp'],
                    ['image/jpeg', 'image/png', 'image/webp'],
                    2 * 1024 * 1024
                );
                $updateData['foto_path'] = $newFoto;
            } catch (RuntimeException $e) {
                $this->flash('error', $e->getMessage(), 'Upload Foto Gagal');
                $this->redirect(AppUrlHelper::url('?page=profil'));
            }
        }

        try {
            $userModel->update($userId, $updateData);
        } catch (Throwable $e) {
            if ($newFoto !== null) {
                $this->deleteSafeProfilFile($newFoto);
            }
            $this->flash('error', 'Gagal menyimpan perubahan profil.', 'Kesalahan');
            $this->redirect(AppUrlHelper::url('?page=profil'));
        }

        // Remove replaced old profile photo safely
        if ($newFoto !== null && $oldFoto !== '' && $oldFoto !== $newFoto && $oldFoto !== 'default_profile.png') {
            $this->deleteSafeProfilFile($oldFoto);
        }

        // Refresh active session display metadata (never mutating role)
        $_SESSION['auth_user']['nama_lengkap'] = $nama;
        $_SESSION['auth_user']['nip'] = $nip;
        $_SESSION['auth_user']['jabatan'] = $jabatan;
        if ($newFoto !== null) {
            $_SESSION['auth_user']['foto_path'] = $newFoto;
        }
        $_SESSION['nama_lengkap'] = $nama;

        $this->flash('success', 'Profil Anda berhasil diperbarui.', 'Tersimpan');
        $this->redirect(AppUrlHelper::url('?page=profil'));
    }

    public function changePassword(): void
    {
        AuthHelper::requireRoles(ROLES);
        CsrfHelper::requireValid();

        $userId = AuthHelper::id();
        $sessionUser = AuthHelper::user() ?? [];
        $username = (string) ($sessionUser['username'] ?? '');

        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            $this->flash('error', 'Semua kolom kata sandi wajib diisi.', 'Validasi Gagal');
            $this->redirect(AppUrlHelper::url('?page=profil'));
        }

        if (mb_strlen(trim($newPassword), 'UTF-8') < 8) {
            $this->flash('error', 'Kata sandi baru minimal 8 karakter (tidak hanya spasi).', 'Validasi Gagal');
            $this->redirect(AppUrlHelper::url('?page=profil'));
        }

        if (strlen($newPassword) > 72) {
            $this->flash('error', 'Kata sandi baru maksimal 72 byte (batas keamanan bcrypt).', 'Validasi Gagal');
            $this->redirect(AppUrlHelper::url('?page=profil'));
        }

        if (!hash_equals($newPassword, $confirmPassword)) {
            $this->flash('error', 'Konfirmasi kata sandi baru tidak cocok.', 'Validasi Gagal');
            $this->redirect(AppUrlHelper::url('?page=profil'));
        }

        $userModel = new UserModel(Database::pdo());
        $verified = $userModel->verifyAndRehash($username, $currentPassword);
        if ($verified === null || (int) $verified['id_user'] !== $userId) {
            $this->flash('error', 'Kata sandi saat ini tidak sesuai.', 'Verifikasi Gagal');
            $this->redirect(AppUrlHelper::url('?page=profil'));
        }

        try {
            $userModel->resetPassword($userId, $newPassword);
            AuthHelper::refreshSessionPasswordSig($userId);
            CsrfHelper::rotate();
            $this->flash('success', 'Kata sandi berhasil diperbarui dengan enkripsi bcrypt.', 'Keamanan Diperbarui');
        } catch (Throwable $e) {
            $this->flash('error', $e->getMessage(), 'Gagal Mengubah Sandi');
        }

        $this->redirect(AppUrlHelper::url('?page=profil'));
    }

    private function deleteSafeProfilFile(string $filename): void
    {
        if (
            $filename === ''
            || basename($filename) !== $filename
            || str_contains($filename, '..')
            || str_starts_with($filename, '.')
        ) {
            return;
        }
        $base = realpath(UPLOADS_DIR . '/profil');
        if ($base === false) {
            return;
        }
        $target = realpath($base . DIRECTORY_SEPARATOR . $filename);
        if ($target !== false && is_file($target) && str_starts_with($target, rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
            @unlink($target);
        }
    }
}
