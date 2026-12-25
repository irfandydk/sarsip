<?php
declare(strict_types=1);

final class UserController extends Controller
{
    public function index(): void
    {
        AuthHelper::requireRoles(['administrator']);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $users = (new UserModel($pdo))->all();

        $this->render('admin/users', [
            'pageTitle' => 'Kelola User — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Kelola Pengguna',
            'breadcrumb' => 'Sistem / Manajemen Akun & Hak Akses',
            'settings' => $settings,
            'users' => $users,
            'currentUserId' => AuthHelper::id(),
        ], 'app');
    }

    public function createForm(): void
    {
        AuthHelper::requireRoles(['administrator']);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();

        $this->render('admin/user_form', [
            'pageTitle' => 'Tambah User — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Tambah Pengguna Baru',
            'breadcrumb' => 'Sistem / Kelola Pengguna / Tambah',
            'settings' => $settings,
            'mode' => 'create',
            'editUser' => [
                'id_user' => 0,
                'username' => '',
                'nama_lengkap' => '',
                'nip' => '',
                'jabatan' => '',
                'unit_kerja' => (string) ($settings['nama_unit_kerja'] ?? ''),
                'instansi' => (string) ($settings['nama_instansi'] ?? ''),
                'tmt_cpns' => '',
                'no_hp' => '',
                'role' => 'admin',
            ],
            'currentUserId' => AuthHelper::id(),
        ], 'app');
    }

    public function editForm(): void
    {
        AuthHelper::requireRoles(['administrator']);

        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $editUser = $id > 0 ? (new UserModel($pdo))->find($id) : null;

        if ($editUser === null) {
            $this->flash('error', 'Pengguna tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=data_user'));
        }

        $this->render('admin/user_form', [
            'pageTitle' => 'Edit User — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Edit Pengguna',
            'breadcrumb' => 'Sistem / Kelola Pengguna / Edit',
            'settings' => $settings,
            'mode' => 'edit',
            'editUser' => $editUser,
            'currentUserId' => AuthHelper::id(),
        ], 'app');
    }

    /**
     * Pure/testable server-side validator enforcing strictly the 4 active roles.
     *
     * @param array<string, mixed> $input
     * @return array{ok: bool, errors: array<int, string>, data: array<string, mixed>}
     */
    public function validateUserPayload(array $input, bool $isCreate = true): array
    {
        $errors = [];
        $username = trim((string) ($input['username'] ?? ''));
        $nama = trim((string) ($input['nama_lengkap'] ?? ''));
        $role = trim((string) ($input['role'] ?? ''));
        $password = (string) ($input['password'] ?? '');
        $tmtCpns = trim((string) ($input['tmt_cpns'] ?? ''));

        if ($isCreate) {
            if ($username === '') {
                $errors[] = 'Username wajib diisi.';
            } elseif (preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username) !== 1) {
                $errors[] = 'Username hanya boleh berisi huruf, angka, titik, garis bawah, atau strip (3-50 karakter).';
            }
            if (mb_strlen(trim($password), 'UTF-8') < 8) {
                $errors[] = 'Password awal minimal 8 karakter (tidak hanya spasi).';
            } elseif (strlen($password) > 72) {
                $errors[] = 'Password awal maksimal 72 byte (batas keamanan bcrypt).';
            }
        }

        if ($nama === '') {
            $errors[] = 'Nama lengkap wajib diisi.';
        }

        if (!in_array($role, ROLES, true)) {
            $errors[] = 'Role tidak valid. Pilih salah satu dari: ' . implode(', ', ROLES) . '.';
        }

        if ($tmtCpns !== '' && !self::isValidIsoDate($tmtCpns)) {
            $errors[] = 'Format tanggal TMT CPNS tidak valid (gunakan YYYY-MM-DD).';
        }

        return [
            'ok' => $errors === [],
            'errors' => $errors,
            'data' => [
                'username' => $username,
                'password' => $password,
                'nama_lengkap' => $nama,
                'nip' => trim((string) ($input['nip'] ?? '')),
                'jabatan' => trim((string) ($input['jabatan'] ?? '')),
                'unit_kerja' => trim((string) ($input['unit_kerja'] ?? '')),
                'instansi' => trim((string) ($input['instansi'] ?? '')),
                'tmt_cpns' => $tmtCpns === '' ? null : $tmtCpns,
                'no_hp' => trim((string) ($input['no_hp'] ?? '')),
                'role' => $role,
            ],
        ];
    }

    public function store(): void
    {
        AuthHelper::requireRoles(['administrator']);
        CsrfHelper::requireValid();

        $validation = $this->validateUserPayload($_POST, true);
        if (!$validation['ok']) {
            $this->flash('error', implode(' ', $validation['errors']), 'Validasi Gagal');
            $this->redirect(AppUrlHelper::url('?page=tambah_user'));
        }

        try {
            (new UserModel(Database::pdo()))->create($validation['data']);
            $this->flash('success', 'Pengguna baru berhasil ditambahkan.', 'Berhasil');
            $this->redirect(AppUrlHelper::url('?page=data_user'));
        } catch (Throwable $e) {
            $this->flash('error', $e->getMessage(), 'Gagal Menambah Pengguna');
            $this->redirect(AppUrlHelper::url('?page=tambah_user'));
        }
    }

    public function update(): void
    {
        AuthHelper::requireRoles(['administrator']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_user']) ? (int) $_POST['id_user'] : 0;
        $userModel = new UserModel(Database::pdo());
        $existing = $id > 0 ? $userModel->find($id) : null;

        if ($existing === null) {
            $this->flash('error', 'Pengguna tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=data_user'));
        }

        $validation = $this->validateUserPayload($_POST, false);
        if (!$validation['ok']) {
            $this->flash('error', implode(' ', $validation['errors']), 'Validasi Gagal');
            $this->redirect(AppUrlHelper::url('?page=edit_user&id=' . $id));
        }

        // Prevent self-demotion from administrator
        if ($id === AuthHelper::id() && $validation['data']['role'] !== 'administrator') {
            $this->flash('error', 'Anda tidak dapat menurunkan peran akun administrator Anda sendiri.', 'Ditolak');
            $this->redirect(AppUrlHelper::url('?page=edit_user&id=' . $id));
        }

        $updateData = $validation['data'];
        unset($updateData['username'], $updateData['password']);

        try {
            $userModel->update($id, $updateData);
            if ($id === AuthHelper::id()) {
                $_SESSION['auth_user']['nama_lengkap'] = $updateData['nama_lengkap'];
                $_SESSION['nama_lengkap'] = $updateData['nama_lengkap'];
            }
            $this->flash('success', 'Data pengguna berhasil diperbarui.', 'Tersimpan');
            $this->redirect(AppUrlHelper::url('?page=data_user'));
        } catch (Throwable $e) {
            $this->flash('error', $e->getMessage(), 'Gagal Memperbarui');
            $this->redirect(AppUrlHelper::url('?page=edit_user&id=' . $id));
        }
    }

    public function resetPassword(): void
    {
        AuthHelper::requireRoles(['administrator']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_user']) ? (int) $_POST['id_user'] : 0;
        $newPass = (string) ($_POST['new_password'] ?? '');
        $confirmPass = (string) ($_POST['confirm_password'] ?? '');

        if ($id <= 0) {
            $this->flash('error', 'ID pengguna tidak valid.', 'Gagal');
            $this->redirect(AppUrlHelper::url('?page=data_user'));
        }
        if (mb_strlen(trim($newPass), 'UTF-8') < 8) {
            $this->flash('error', 'Password baru minimal 8 karakter (tidak hanya spasi).', 'Validasi Gagal');
            $this->redirect(AppUrlHelper::url('?page=data_user'));
        }
        if (strlen($newPass) > 72) {
            $this->flash('error', 'Password baru maksimal 72 byte (batas keamanan bcrypt).', 'Validasi Gagal');
            $this->redirect(AppUrlHelper::url('?page=data_user'));
        }
        if (!hash_equals($newPass, $confirmPass)) {
            $this->flash('error', 'Konfirmasi password baru tidak cocok.', 'Validasi Gagal');
            $this->redirect(AppUrlHelper::url('?page=data_user'));
        }

        $userModel = new UserModel(Database::pdo());
        if ($userModel->find($id) === null) {
            $this->flash('error', 'Pengguna tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=data_user'));
        }

        try {
            $userModel->resetPassword($id, $newPass);
            $this->flash('success', 'Password pengguna berhasil direset dengan bcrypt.', 'Password Direset');
        } catch (Throwable $e) {
            $this->flash('error', $e->getMessage(), 'Gagal Reset Password');
        }

        $this->redirect(AppUrlHelper::url('?page=data_user'));
    }

    public function delete(): void
    {
        AuthHelper::requireRoles(['administrator']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_user']) ? (int) $_POST['id_user'] : 0;
        if ($id <= 0) {
            $this->flash('error', 'ID pengguna tidak valid.', 'Gagal');
            $this->redirect(AppUrlHelper::url('?page=data_user'));
        }

        if ($id === AuthHelper::id()) {
            $this->flash('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.', 'Aksi Ditolak');
            $this->redirect(AppUrlHelper::url('?page=data_user'));
        }

        $userModel = new UserModel(Database::pdo());
        $target = $userModel->find($id);
        if ($target === null) {
            $this->flash('error', 'Pengguna tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=data_user'));
        }

        $oldFoto = (string) ($target['foto_path'] ?? '');
        try {
            $userModel->delete($id);
            if ($oldFoto !== '' && $oldFoto !== 'default_profile.png' && basename($oldFoto) === $oldFoto) {
                $base = realpath(UPLOADS_DIR . '/profil');
                if ($base !== false) {
                    $path = realpath($base . DIRECTORY_SEPARATOR . $oldFoto);
                    if ($path !== false && is_file($path) && str_starts_with($path, rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
                        @unlink($path);
                    }
                }
            }
            $this->flash('success', 'Akun pengguna berhasil dihapus.', 'Terhapus');
        } catch (Throwable $e) {
            $this->flash('error', 'Akun tidak dapat dihapus karena masih terkait dengan data lain.', 'Gagal Menghapus');
        }

        $this->redirect(AppUrlHelper::url('?page=data_user'));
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
