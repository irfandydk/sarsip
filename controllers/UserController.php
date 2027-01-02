<?php
declare(strict_types=1);

final class UserController extends Controller
{
    public function index(): void
    {
        AuthHelper::requireCan('sistem', 'view');
        (new SistemController())->index('user');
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
                'foto_path' => '',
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
            $this->redirect(AppUrlHelper::url('?page=sistem&tab=user'));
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
     * Pure/testable server-side validator enforcing strictly the 4 active roles,
     * username format on both create & edit, and password policy (required on create, optional on edit).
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
        $hasConfirmKey = array_key_exists('confirm_password', $input);
        $confirmPassword = $hasConfirmKey ? (string) $input['confirm_password'] : '';
        $tmtCpns = trim((string) ($input['tmt_cpns'] ?? ''));

        if ($username === '') {
            $errors[] = 'Username wajib diisi.';
        } elseif (preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username) !== 1) {
            $errors[] = 'Username hanya boleh berisi huruf, angka, titik, garis bawah, atau strip (3-50 karakter).';
        }

        if ($isCreate) {
            if (mb_strlen(trim($password), 'UTF-8') < 8) {
                $errors[] = 'Password awal minimal 8 karakter (tidak hanya spasi).';
            } elseif (strlen($password) > 72) {
                $errors[] = 'Password awal maksimal 72 byte (batas keamanan bcrypt).';
            } elseif ($hasConfirmKey && !hash_equals($password, $confirmPassword)) {
                $errors[] = 'Konfirmasi kata sandi tidak cocok.';
            }
        } elseif ($password !== '' || $confirmPassword !== '') {
            if (mb_strlen(trim($password), 'UTF-8') < 8) {
                $errors[] = 'Password baru minimal 8 karakter (tidak hanya spasi).';
            } elseif (strlen($password) > 72) {
                $errors[] = 'Password baru maksimal 72 byte (batas keamanan bcrypt).';
            } elseif ($hasConfirmKey && !hash_equals($password, $confirmPassword)) {
                $errors[] = 'Konfirmasi kata sandi baru tidak cocok.';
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

        $permissionsJson = null;
        if (array_key_exists('permissions', $input) && is_array($input['permissions'])) {
            $sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
            if (!class_exists('PermissionService')) {
                require_once $sarsipRoot . '/services/PermissionService.php';
            }
            $cleanPerms = PermissionService::sanitizePermissions($input['permissions']);
            $preset = PermissionService::rolePreset($role);
            $merged = array_merge($preset, $cleanPerms);
            // Simpan JSON hanya jika berbeda dari preset bawaan role agar backward-compatible
            if ($merged !== $preset) {
                $permissionsJson = json_encode($merged, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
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
                'permissions_json' => $permissionsJson,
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

        $createData = $validation['data'];
        $isActorAdmin = AuthHelper::hasRole(['administrator']);
        if (!$isActorAdmin && $createData['role'] === 'administrator') {
            $this->flash('error', 'Hanya Administrator yang dapat membuat akun dengan peran Administrator.', 'Ditolak');
            $this->redirect(AppUrlHelper::url('?page=tambah_user'));
        }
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
                $createData['foto_path'] = $newFoto;
            } catch (RuntimeException $e) {
                $this->flash('error', $e->getMessage(), 'Upload Foto Gagal');
                $this->redirect(AppUrlHelper::url('?page=tambah_user'));
            }
        }

        try {
            (new UserModel(Database::pdo()))->create($createData);
            $this->flash('success', 'Pengguna baru berhasil ditambahkan.', 'Berhasil');
            $this->redirect(AppUrlHelper::url('?page=sistem&tab=user'));
        } catch (Throwable $e) {
            if ($newFoto !== null) {
                UploadHelper::deleteSafe(UPLOADS_DIR . '/profil', $newFoto);
            }
            $this->flash('error', $e->getMessage(), 'Gagal Menambah Pengguna');
            $this->redirect(AppUrlHelper::url('?page=tambah_user'));
        }
    }

    public function update(): void
    {
        AuthHelper::requireRoles(['administrator']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_user']) ? (int) $_POST['id_user'] : 0;
        $pdo = Database::pdo();
        $userModel = new UserModel($pdo);
        $existing = $id > 0 ? $userModel->find($id) : null;

        if ($existing === null) {
            $this->flash('error', 'Pengguna tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=sistem&tab=user'));
        }

        $validation = $this->validateUserPayload($_POST, false);
        if (!$validation['ok']) {
            $this->flash('error', implode(' ', $validation['errors']), 'Validasi Gagal');
            $this->redirect(AppUrlHelper::url('?page=edit_user&id=' . $id));
        }

        // Prevent privilege escalation for non-administrator operators
        $isActorAdmin = AuthHelper::hasRole(['administrator']);
        $isSelfEdit = ($id === AuthHelper::id());
        if (!$isActorAdmin) {
            if (($existing['role'] ?? '') === 'administrator' || $validation['data']['role'] === 'administrator') {
                $this->flash('error', 'Hanya Administrator yang dapat mengubah atau menetapkan akun Administrator.', 'Ditolak');
                $this->redirect(AppUrlHelper::url('?page=edit_user&id=' . $id));
            }
            if ($isSelfEdit) {
                if ($validation['data']['role'] !== (string) ($existing['role'] ?? '')) {
                    $this->flash('error', 'Anda tidak dapat mengubah peran akun Anda sendiri.', 'Ditolak');
                    $this->redirect(AppUrlHelper::url('?page=edit_user&id=' . $id));
                }
                if ($validation['data']['permissions_json'] !== ($existing['permissions_json'] ?? null)) {
                    $this->flash('error', 'Anda tidak dapat mengubah hak akses modul akun Anda sendiri.', 'Ditolak');
                    $this->redirect(AppUrlHelper::url('?page=edit_user&id=' . $id));
                }
            }
        }

        // Prevent self-demotion from administrator or locking self out of Sistem
        if ($isSelfEdit && $isActorAdmin && $validation['data']['role'] !== 'administrator') {
            $this->flash('error', 'Anda tidak dapat menurunkan peran akun administrator Anda sendiri.', 'Ditolak');
            $this->redirect(AppUrlHelper::url('?page=edit_user&id=' . $id));
        }
        if ($id === AuthHelper::id() && !empty($validation['data']['permissions_json'])) {
            $decodedSelf = json_decode((string) $validation['data']['permissions_json'], true);
            if (is_array($decodedSelf) && ($decodedSelf['sistem'] ?? 'full') !== 'full') {
                $decodedSelf['sistem'] = 'full';
                $preset = PermissionService::rolePreset($validation['data']['role']);
                $validation['data']['permissions_json'] = ($decodedSelf === $preset)
                    ? null
                    : json_encode($decodedSelf, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        }

        $updateData = $validation['data'];
        $newPassword = (string) ($updateData['password'] ?? '');
        unset($updateData['password']);

        $oldFoto = (string) ($existing['foto_path'] ?? '');
        $newFoto = null;
        $removeOldFoto = (($_POST['hapus_foto'] ?? '') === '1');
        $fotoChanged = false;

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
                $fotoChanged = true;
                $removeOldFoto = true;
            } catch (RuntimeException $e) {
                $this->flash('error', $e->getMessage(), 'Upload Foto Gagal');
                $this->redirect(AppUrlHelper::url('?page=edit_user&id=' . $id));
            }
        } elseif ($removeOldFoto) {
            $updateData['foto_path'] = null;
            $fotoChanged = true;
        }

        try {
            $pdo->beginTransaction();
            $userModel->update($id, $updateData);
            if ($newPassword !== '') {
                $userModel->resetPassword($id, $newPassword);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($newFoto !== null) {
                UploadHelper::deleteSafe(UPLOADS_DIR . '/profil', $newFoto);
            }
            $this->flash('error', $e->getMessage(), 'Gagal Memperbarui');
            $this->redirect(AppUrlHelper::url('?page=edit_user&id=' . $id));
        }

        if ($removeOldFoto && $oldFoto !== '' && $oldFoto !== $newFoto && $oldFoto !== 'default_profile.png') {
            UploadHelper::deleteSafe(UPLOADS_DIR . '/profil', $oldFoto);
        }

        if ($id === AuthHelper::id()) {
            $_SESSION['auth_user']['username'] = $updateData['username'];
            $_SESSION['auth_user']['nama_lengkap'] = $updateData['nama_lengkap'];
            $_SESSION['auth_user']['nip'] = $updateData['nip'];
            $_SESSION['auth_user']['jabatan'] = $updateData['jabatan'];
            $_SESSION['auth_user']['unit_kerja'] = $updateData['unit_kerja'];
            $_SESSION['auth_user']['instansi'] = $updateData['instansi'];
            if ($fotoChanged) {
                $_SESSION['auth_user']['foto_path'] = $updateData['foto_path'] ?? '';
            }
            $_SESSION['username'] = $updateData['username'];
            $_SESSION['nama_lengkap'] = $updateData['nama_lengkap'];
            if ($newPassword !== '') {
                AuthHelper::refreshSessionPasswordSig($id);
                CsrfHelper::rotate();
            } else {
                AuthHelper::clearUserCache();
            }
        }

        $msg = $newPassword !== ''
            ? 'Data pengguna dan kata sandi baru berhasil diperbarui.'
            : 'Data pengguna berhasil diperbarui.';
        $this->flash('success', $msg, 'Tersimpan');
        $this->redirect(AppUrlHelper::url('?page=sistem&tab=user'));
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
            $this->redirect(AppUrlHelper::url('?page=sistem&tab=user'));
        }
        if (mb_strlen(trim($newPass), 'UTF-8') < 8) {
            $this->flash('error', 'Password baru minimal 8 karakter (tidak hanya spasi).', 'Validasi Gagal');
            $this->redirect(AppUrlHelper::url('?page=sistem&tab=user'));
        }
        if (strlen($newPass) > 72) {
            $this->flash('error', 'Password baru maksimal 72 byte (batas keamanan bcrypt).', 'Validasi Gagal');
            $this->redirect(AppUrlHelper::url('?page=sistem&tab=user'));
        }
        if (!hash_equals($newPass, $confirmPass)) {
            $this->flash('error', 'Konfirmasi password baru tidak cocok.', 'Validasi Gagal');
            $this->redirect(AppUrlHelper::url('?page=sistem&tab=user'));
        }

        $userModel = new UserModel(Database::pdo());
        if ($userModel->find($id) === null) {
            $this->flash('error', 'Pengguna tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=sistem&tab=user'));
        }

        try {
            $userModel->resetPassword($id, $newPass);
            $this->flash('success', 'Password pengguna berhasil direset dengan bcrypt.', 'Password Direset');
        } catch (Throwable $e) {
            $this->flash('error', $e->getMessage(), 'Gagal Reset Password');
        }

        $this->redirect(AppUrlHelper::url('?page=sistem&tab=user'));
    }

    public function delete(): void
    {
        AuthHelper::requireRoles(['administrator']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_user']) ? (int) $_POST['id_user'] : 0;
        if ($id <= 0) {
            $this->flash('error', 'ID pengguna tidak valid.', 'Gagal');
            $this->redirect(AppUrlHelper::url('?page=sistem&tab=user'));
        }

        if ($id === AuthHelper::id()) {
            $this->flash('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.', 'Aksi Ditolak');
            $this->redirect(AppUrlHelper::url('?page=sistem&tab=user'));
        }

        $userModel = new UserModel(Database::pdo());
        $target = $userModel->find($id);
        if ($target === null) {
            $this->flash('error', 'Pengguna tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=sistem&tab=user'));
        }

        if ($userModel->isReferenced($id)) {
            $this->flash('warning', 'Akun pengguna ini masih tercatat pada dokumen arsip, penomoran surat, kontrak pengadaan, atau berkas keuangan sehingga tidak dapat dihapus.', 'Tidak Dapat Dihapus');
            $this->redirect(AppUrlHelper::url('?page=sistem&tab=user'));
        }

        $oldFoto = (string) ($target['foto_path'] ?? '');
        try {
            $userModel->delete($id);
            if ($oldFoto !== '' && $oldFoto !== 'default_profile.png') {
                UploadHelper::deleteSafe(UPLOADS_DIR . '/profil', $oldFoto);
            }
            $this->flash('success', 'Akun pengguna berhasil dihapus.', 'Terhapus');
        } catch (Throwable $e) {
            $this->flash('error', 'Akun tidak dapat dihapus karena masih terkait dengan data lain.', 'Gagal Menghapus');
        }

        $this->redirect(AppUrlHelper::url('?page=sistem&tab=user'));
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
