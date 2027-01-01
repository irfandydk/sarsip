<?php
declare(strict_types=1);

final class UserModel extends Model
{
    private const PUBLIC_COLUMNS = 'id_user, username, nama_lengkap, nip, jabatan, unit_kerja, instansi, tmt_cpns, no_hp, role, permissions_json, created_at, foto_path';

    /**
     * @return array<string, mixed>|null
     */
    public function findByUsername(string $username): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT ' . self::PUBLIC_COLUMNS . ', password FROM users WHERE username = ? LIMIT 1'
        );
        $stmt->execute([trim($username)]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * Verify password (bcrypt or legacy MD5). Automatically rehashes MD5 (or outdated bcrypt cost)
     * to PASSWORD_BCRYPT upon successful login. Never returns the password hash.
     *
     * @return array<string, mixed>|null
     */
    public function verifyAndRehash(string $username, string $plainPassword): ?array
    {
        if (trim($username) === '' || $plainPassword === '') {
            return null;
        }

        $user = $this->findByUsername($username);
        if ($user === null) {
            return null;
        }

        $stored = (string) ($user['password'] ?? '');
        if ($stored === '') {
            return null;
        }

        $info = password_get_info($stored);
        $isModernHash = ($info['algo'] !== null && $info['algo'] !== 0);
        $verified = false;
        $needsRehash = false;

        if ($isModernHash) {
            $verified = password_verify($plainPassword, $stored);
            if ($verified && password_needs_rehash($stored, PASSWORD_BCRYPT)) {
                $needsRehash = true;
            }
        } elseif (preg_match('/^[a-f0-9]{32}$/i', $stored) === 1) {
            $verified = hash_equals(strtolower($stored), md5($plainPassword));
            if ($verified) {
                $needsRehash = true;
            }
        }

        if (!$verified) {
            return null;
        }

        if ($needsRehash) {
            $newHash = password_hash($plainPassword, PASSWORD_BCRYPT);
            $upd = $this->db->prepare('UPDATE users SET password = ? WHERE id_user = ?');
            $upd->execute([$newHash, (int) $user['id_user']]);
        }

        unset($user['password']);
        return $user;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        $stmt = $this->db->query(
            'SELECT ' . self::PUBLIC_COLUMNS . " FROM users ORDER BY FIELD(role, 'administrator', 'admin', 'kepegawaian', 'keuangan', 'pengadaan'), nama_lengkap ASC, username ASC"
        );
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT ' . self::PUBLIC_COLUMNS . ' FROM users WHERE id_user = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $username = trim((string) ($data['username'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $role = (string) ($data['role'] ?? 'admin');

        if ($username === '' || $password === '') {
            throw new InvalidArgumentException('Username dan password wajib diisi.');
        }
        if (!in_array($role, ROLES, true)) {
            throw new InvalidArgumentException('Role pengguna tidak valid.');
        }

        $existsStmt = $this->db->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
        $existsStmt->execute([$username]);
        if ((int) $existsStmt->fetchColumn() > 0) {
            throw new RuntimeException('Username sudah digunakan.');
        }

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $this->db->prepare(
            'INSERT INTO users (username, password, nama_lengkap, nip, jabatan, unit_kerja, instansi, tmt_cpns, no_hp, role, permissions_json, foto_path)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $username,
            $hash,
            trim((string) ($data['nama_lengkap'] ?? '')),
            self::nullableString($data['nip'] ?? null),
            self::nullableString($data['jabatan'] ?? null),
            self::nullableString($data['unit_kerja'] ?? null),
            self::nullableString($data['instansi'] ?? null),
            self::nullableString($data['tmt_cpns'] ?? null),
            self::nullableString($data['no_hp'] ?? null),
            $role,
            self::nullableString($data['permissions_json'] ?? null),
            self::nullableString($data['foto_path'] ?? null),
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        $allowed = ['username', 'nama_lengkap', 'nip', 'jabatan', 'unit_kerja', 'instansi', 'tmt_cpns', 'no_hp', 'role', 'permissions_json', 'foto_path'];
        $sets = [];
        $params = [];

        foreach ($allowed as $col) {
            if (!array_key_exists($col, $data)) {
                continue;
            }
            if ($col === 'username') {
                $username = trim((string) $data['username']);
                if ($username === '') {
                    throw new InvalidArgumentException('Username wajib diisi.');
                }
                $existsStmt = $this->db->prepare('SELECT COUNT(*) FROM users WHERE username = ? AND id_user <> ?');
                $existsStmt->execute([$username, $id]);
                if ((int) $existsStmt->fetchColumn() > 0) {
                    throw new RuntimeException('Username sudah digunakan.');
                }
                $sets[] = "`{$col}` = ?";
                $params[] = $username;
            } elseif ($col === 'role') {
                $role = (string) $data['role'];
                if (!in_array($role, ROLES, true)) {
                    throw new InvalidArgumentException('Role pengguna tidak valid.');
                }
                $sets[] = "`{$col}` = ?";
                $params[] = $role;
            } else {
                $sets[] = "`{$col}` = ?";
                $params[] = ($col === 'nama_lengkap')
                    ? trim((string) $data[$col])
                    : self::nullableString($data[$col]);
            }
        }

        if ($sets === []) {
            return false;
        }

        $params[] = $id;
        $stmt = $this->db->prepare('UPDATE users SET ' . implode(', ', $sets) . ' WHERE id_user = ?');
        return $stmt->execute($params);
    }

    public function resetPassword(int $id, string $newPass): bool
    {
        if (strlen($newPass) < 6) {
            throw new InvalidArgumentException('Password baru minimal 6 karakter.');
        }
        $hash = password_hash($newPass, PASSWORD_BCRYPT);
        $stmt = $this->db->prepare('UPDATE users SET password = ? WHERE id_user = ?');
        return $stmt->execute([$hash, $id]);
    }

    public function isReferenced(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        $checks = [
            'SELECT COUNT(*) FROM documents WHERE id_user = ?',
            'SELECT COUNT(*) FROM penomoran_surat WHERE created_by = ?',
            'SELECT COUNT(*) FROM pengadaan_kontrak WHERE created_by = ? OR updated_by = ?',
            'SELECT COUNT(*) FROM sppd_arsip_dokumen WHERE uploaded_by = ?',
            'SELECT COUNT(*) FROM keuangan_dokumen_acuan WHERE uploaded_by = ?',
        ];
        foreach ($checks as $sql) {
            try {
                $stmt = $this->db->prepare($sql);
                $params = substr_count($sql, '?') === 2 ? [$id, $id] : [$id];
                $stmt->execute($params);
                if ((int) $stmt->fetchColumn() > 0) {
                    return true;
                }
            } catch (PDOException $e) {
                $state = (string) $e->getCode();
                if (!in_array($state, ['42S02', '42S22'], true)) {
                    throw $e;
                }
            }
        }

        return false;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM users WHERE id_user = ?');
        return $stmt->execute([$id]);
    }

    private static function nullableString(mixed $v): ?string
    {
        if ($v === null) {
            return null;
        }
        $trimmed = trim((string) $v);
        return $trimmed === '' ? null : $trimmed;
    }
}
