<?php
declare(strict_types=1);

final class FileViewController extends Controller
{
    private const BLOCKED_EXTENSIONS = ['php', 'php3', 'php4', 'php5', 'phtml', 'phar', 'htaccess', 'htpasswd', 'env', 'sh', 'sql'];
    private const ASSET_IMAGE_EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp', 'gif'];
    private const SCOPE_ALLOWED_EXTENSIONS = [
        'asset' => self::ASSET_IMAGE_EXTENSIONS,
        'pengadaan_arsip' => ['pdf'],
        'pengadaan_rekanan' => ['pdf'],
        'pengadaan_dokumentasi' => ['jpg', 'jpeg', 'png', 'webp'],
        'surat_dinas_foto' => ['jpg', 'jpeg', 'png', 'webp'],
    ];

    /**
     * Returns allowed root directories mapped by storage scope.
     *
     * @return array<string, string>
     */
    private static function scopeDirs(): array
    {
        $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
        return [
            'doc_asli' => UPLOADS_DIR . '/doc_asli',
            'doc_signed' => UPLOADS_DIR . '/doc_signed',
            'cuti' => UPLOADS_DIR . '/cuti',
            'profil' => UPLOADS_DIR . '/profil',
            'sppd' => UPLOADS_DIR . '/sppd',
            'acuan_keuangan' => UPLOADS_DIR . '/acuan_keuangan',
            'pengadaan_arsip' => UPLOADS_DIR . '/pengadaan_arsip',
            'pengadaan_rekanan' => UPLOADS_DIR . '/pengadaan_rekanan',
            'pengadaan_dokumentasi' => UPLOADS_DIR . '/pengadaan_dokumentasi',
            'surat_dinas_foto' => UPLOADS_DIR . '/surat_dinas_foto',
            'asset' => $root . '/assets',
        ];
    }

    /**
     * Strictly resolves a single filename within an allowlisted scope directory.
     * Returns null on any traversal attempt, disallowed extension, or missing file.
     */
    public static function resolveSafePath(string $scope, string $filename): ?string
    {
        $dirs = self::scopeDirs();
        if (!array_key_exists($scope, $dirs)) {
            return null;
        }

        if ($filename === '' || str_contains($filename, "\0")) {
            return null;
        }

        // Reject any path separator, dotfile, or parent traversal BEFORE basename()
        if (
            str_contains($filename, '/')
            || str_contains($filename, '\\')
            || str_contains($filename, '..')
            || str_starts_with($filename, '.')
            || basename($filename) !== $filename
        ) {
            return null;
        }

        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if ($ext === '' || in_array($ext, self::BLOCKED_EXTENSIONS, true)) {
            return null;
        }

        if (isset(self::SCOPE_ALLOWED_EXTENSIONS[$scope]) && !in_array($ext, self::SCOPE_ALLOWED_EXTENSIONS[$scope], true)) {
            return null;
        }

        $realBase = realpath($dirs[$scope]);
        if ($realBase === false || !is_dir($realBase)) {
            return null;
        }

        $realTarget = realpath($realBase . DIRECTORY_SEPARATOR . $filename);
        if ($realTarget === false || !is_file($realTarget)) {
            return null;
        }

        $basePrefix = rtrim($realBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (!str_starts_with($realTarget, $basePrefix)) {
            return null;
        }

        return $realTarget;
    }

    private static function ensurePermissionService(): void
    {
        if (!class_exists('PermissionService')) {
            $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
            $svc = $root . '/services/PermissionService.php';
            if (is_file($svc)) {
                require_once $svc;
            }
        }
    }

    /**
     * @param array<string, mixed>|null $user
     * @param list<string> $defaultRoles
     */
    private static function canAccessModule(?array $user, string $module, array $defaultRoles): bool
    {
        if ($user === null) {
            return false;
        }
        self::ensurePermissionService();
        if (PermissionService::hasCustomPermissions($user)) {
            return PermissionService::can($user, $module, 'view');
        }
        return in_array((string) ($user['role'] ?? ''), $defaultRoles, true);
    }

    /**
     * Authorization check for a document record (either valid QR hash or logged-in user + role/visibility).
     *
     * @param array<string, mixed> $doc
     * @param array<string, mixed>|null $user
     */
    public static function authorizeDocument(array $doc, ?array $user, ?string $qrHash = null, bool $linkedToSppd = false): bool
    {
        $skkaad = strtolower(trim((string) ($doc['skkaad'] ?? 'Biasa')));
        $isClassified = in_array($skkaad, ['rahasia', 'sangat rahasia'], true);

        if ($qrHash !== null && $qrHash !== '') {
            if ($isClassified) {
                return false;
            }
            // Visibilitas private tidak boleh diakses lewat QR publik.
            if (strtolower(trim((string) ($doc['visibility'] ?? 'public'))) !== 'public') {
                return false;
            }
            $normalizedQr = strtolower(trim($qrHash));
            $fileHash = strtolower(trim((string) ($doc['file_hash'] ?? '')));
            $signedHash = strtolower(trim((string) ($doc['signed_file_hash'] ?? '')));
            if ($fileHash !== '' && hash_equals($fileHash, $normalizedQr)) {
                return true;
            }
            if ($signedHash !== '' && hash_equals($signedHash, $normalizedQr)) {
                return true;
            }
            return false;
        }

        if ($user === null) {
            return false;
        }

        self::ensurePermissionService();
        $role = (string) ($user['role'] ?? '');
        if (PermissionService::hasCustomPermissions($user)) {
            if (PermissionService::can($user, 'arsip', 'view')) {
                if (!$isClassified) {
                    return true;
                }
                return PermissionService::can($user, 'arsip', 'edit') || $role === 'administrator';
            }
            if (PermissionService::can($user, 'keuangan', 'view') && $linkedToSppd) {
                $isSp = strtolower(trim((string) ($doc['kategori'] ?? ''))) === 'surat perintah';
                if ($isSp && !$isClassified) {
                    return true;
                }
            }
            return false;
        }

        if (in_array($role, ['administrator', 'admin'], true)) {
            return true;
        }
        if ($role === 'keuangan' && $linkedToSppd) {
            $isSp = strtolower(trim((string) ($doc['kategori'] ?? ''))) === 'surat perintah';
            if ($isSp && !$isClassified) {
                return true;
            }
        }

        $ownerId = (int) ($doc['id_user'] ?? 0);
        $userId = (int) ($user['id_user'] ?? -1);
        if ($ownerId > 0 && $ownerId === $userId) {
            return true;
        }

        // Strict RBAC for id_doc access: non-owner roles cannot bypass Arsip RBAC via visibility='public'
        // (public QR verification remains accessible via valid $qrHash above).
        return false;
    }

    /**
     * Authorize and resolve a file request without streaming output (pure & testable).
     *
     * @param array<string, mixed>|null $user
     * @return array{status: int, path: ?string, filename: ?string, disposition: string, cache: string, error: ?string}
     */
    public static function authorizeAndResolve(
        string $scope,
        int $id,
        string $variant,
        ?string $qrHash,
        ?array $user,
        ?PDO $pdo = null,
        string $assetType = 'logo',
        bool $isHistory = false
    ): array {
        $db = $pdo ?? Database::pdo();
        $cleanVariant = strtolower(trim($variant));
        $disposition = ($cleanVariant === 'download') ? 'attachment' : 'inline';
        $hash = ($qrHash !== null) ? strtolower(trim($qrHash)) : '';

        if ($scope === 'asset') {
            $settingModel = new AppSettingModel($db);
            $settings = $settingModel->get();

            $candidates = ($assetType === 'kop')
                ? [(string) ($settings['kop_surat'] ?? '')]
                : [(string) ($settings['logo'] ?? ''), (string) ($settings['logo_path'] ?? '')];

            foreach ($candidates as $candidate) {
                $path = self::resolveSafePath('asset', $candidate);
                if ($path !== null) {
                    return [
                        'status' => 200,
                        'path' => $path,
                        'filename' => SecurityHelper::sanitizeFilename(basename($path)),
                        'disposition' => 'inline',
                        'cache' => 'public, max-age=3600',
                        'error' => null,
                    ];
                }
            }

            return self::errorResult(404, 'Aset tidak ditemukan.');
        }

        if ($scope === 'profil') {
            if ($user === null) {
                return self::errorResult(403, 'Silakan login untuk melihat foto profil.');
            }
            $selfId = (int) ($user['id_user'] ?? 0);
            $targetId = $id > 0 ? $id : $selfId;
            if ($targetId <= 0 || ($targetId !== $selfId && (string) ($user['role'] ?? '') !== 'administrator')) {
                return self::errorResult(403, 'Anda tidak berwenang melihat foto profil pengguna lain.');
            }
            $stmt = $db->prepare('SELECT foto_path FROM users WHERE id_user = ? LIMIT 1');
            $stmt->execute([$targetId]);
            $foto = (string) ($stmt->fetchColumn() ?: '');
            $path = self::resolveSafePath('profil', $foto);
            if ($path === null) {
                return self::errorResult(404, 'Foto profil tidak ditemukan.');
            }
            return [
                'status' => 200,
                'path' => $path,
                'filename' => SecurityHelper::sanitizeFilename(basename($path)),
                'disposition' => 'inline',
                'cache' => 'private, max-age=300',
                'error' => null,
            ];
        }

        if ($scope === 'cuti') {
            if ($user === null) {
                return self::errorResult(403, 'Silakan login untuk mengakses berkas cuti.');
            }
            if (!self::canAccessModule($user, 'kepegawaian', ['administrator', 'kepegawaian'])) {
                return self::errorResult(403, 'Anda tidak berwenang mengakses berkas cuti.');
            }
            if ($id <= 0) {
                return self::errorResult(404, 'ID cuti tidak valid.');
            }
            $stmt = $db->prepare('SELECT file_bukti FROM cuti_permohonan WHERE id_cuti = ? LIMIT 1');
            $stmt->execute([$id]);
            $fileBukti = (string) ($stmt->fetchColumn() ?: '');
            $path = self::resolveSafePath('cuti', $fileBukti);
            if ($path === null) {
                return self::errorResult(404, 'Berkas cuti tidak ditemukan.');
            }
            return [
                'status' => 200,
                'path' => $path,
                'filename' => SecurityHelper::sanitizeFilename(basename($path)),
                'disposition' => $disposition,
                'cache' => 'private, max-age=300',
                'error' => null,
            ];
        }

        if ($scope === 'acuan_keuangan') {
            if ($user === null) {
                return self::errorResult(403, 'Silakan login untuk mengakses dokumen acuan.');
            }
            self::ensurePermissionService();
            $role = (string) ($user['role'] ?? '');
            $isCustomUser = PermissionService::hasCustomPermissions($user);
            if ($isCustomUser) {
                $anyAllowed = PermissionService::can($user, 'master', 'view')
                    || PermissionService::can($user, 'arsip', 'view')
                    || PermissionService::can($user, 'keuangan', 'view')
                    || PermissionService::can($user, 'pengadaan', 'view');
                if (!$anyAllowed) {
                    return self::errorResult(403, 'Anda tidak berwenang mengakses dokumen acuan.');
                }
            } elseif (!in_array($role, ['administrator', 'admin', 'keuangan', 'pengadaan'], true)) {
                return self::errorResult(403, 'Anda tidak berwenang mengakses dokumen acuan.');
            }
            if ($id <= 0) {
                return self::errorResult(404, 'ID dokumen acuan tidak valid.');
            }
            $stmt = $db->prepare('SELECT modul, file_path, nama_file_asli FROM keuangan_dokumen_acuan WHERE id_acuan = ? LIMIT 1');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (!is_array($row)) {
                return self::errorResult(404, 'Dokumen acuan tidak ditemukan.');
            }
            $modul = trim((string) ($row['modul'] ?? ''));
            if (!class_exists('DokumenAcuanController')) {
                $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
                require_once $root . '/controllers/DokumenAcuanController.php';
            }
            if ($isCustomUser) {
                $targetMod = match ($modul) {
                    DokumenAcuanModel::MODUL_MASTER_JRA, DokumenAcuanModel::MODUL_MASTER_KLASIFIKASI => 'arsip',
                    DokumenAcuanModel::MODUL_MASTER_SBU, DokumenAcuanModel::MODUL_MASTER_MAK => 'keuangan',
                    DokumenAcuanModel::MODUL_PENGADAAN_REGULASI => 'pengadaan',
                    default => '',
                };
                if ($targetMod === '' || (!PermissionService::can($user, $targetMod, 'view') && !PermissionService::can($user, 'master', 'view'))) {
                    return self::errorResult(403, 'Anda tidak berwenang mengakses dokumen acuan untuk modul ini.');
                }
            } else {
                $allowedRoles = DokumenAcuanController::allowedRolesForModul($modul);
                if ($allowedRoles === [] || !in_array($role, $allowedRoles, true)) {
                    return self::errorResult(403, 'Anda tidak berwenang mengakses dokumen acuan untuk modul ini.');
                }
            }
            $filePath = (string) ($row['file_path'] ?? '');
            $namaAsli = trim((string) ($row['nama_file_asli'] ?? ''));
            $path = self::resolveSafePath('acuan_keuangan', $filePath);
            if ($path === null) {
                return self::errorResult(404, 'Berkas PDF dokumen acuan tidak ditemukan.');
            }
            $downloadName = $namaAsli !== '' ? $namaAsli : basename($path);
            return [
                'status' => 200,
                'path' => $path,
                'filename' => SecurityHelper::sanitizeFilename($downloadName),
                'disposition' => $disposition,
                'cache' => 'private, max-age=300',
                'error' => null,
            ];
        }

        if ($scope === 'sppd') {
            if ($user === null) {
                return self::errorResult(403, 'Silakan login untuk mengakses berkas arsip perjalanan dinas.');
            }
            if (!self::canAccessModule($user, 'keuangan', ['administrator', 'keuangan'])) {
                return self::errorResult(403, 'Anda tidak berwenang mengakses berkas arsip perjalanan dinas.');
            }
            if ($id <= 0) {
                return self::errorResult(404, 'ID berkas arsip SPPD tidak valid.');
            }
            $stmt = $db->prepare('SELECT file_path, nama_file_asli FROM sppd_arsip_dokumen WHERE id_berkas = ? LIMIT 1');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (!is_array($row)) {
                return self::errorResult(404, 'Berkas arsip SPPD tidak ditemukan.');
            }
            $filePath = (string) ($row['file_path'] ?? '');
            $namaAsli = trim((string) ($row['nama_file_asli'] ?? ''));
            $path = self::resolveSafePath('sppd', $filePath);
            if ($path === null) {
                return self::errorResult(404, 'Berkas fisik arsip SPPD tidak ditemukan.');
            }
            $downloadName = $namaAsli !== '' ? $namaAsli : basename($path);
            return [
                'status' => 200,
                'path' => $path,
                'filename' => SecurityHelper::sanitizeFilename($downloadName),
                'disposition' => $disposition,
                'cache' => 'private, max-age=300',
                'error' => null,
            ];
        }

        if ($scope === 'pengadaan_arsip') {
            if ($user === null) {
                return self::errorResult(403, 'Silakan login untuk mengakses arsip dokumen pengadaan.');
            }
            $role = (string) ($user['role'] ?? '');
            if (!self::canAccessModule($user, 'pengadaan', ['administrator', 'pengadaan'])) {
                return self::errorResult(403, 'Anda tidak berwenang mengakses arsip dokumen pengadaan.');
            }
            if ($id <= 0) {
                return self::errorResult(404, 'ID dokumen pengadaan tidak valid.');
            }
            if ($isHistory) {
                $stmt = $db->prepare(
                    'SELECT r.file_pdf, k.deleted_at
                     FROM pengadaan_dokumen_riwayat r
                     INNER JOIN pengadaan_kontrak k ON k.id_kontrak = r.id_kontrak
                     WHERE r.id_riwayat = ? LIMIT 1'
                );
            } else {
                $stmt = $db->prepare(
                    'SELECT d.file_pdf, k.deleted_at
                     FROM pengadaan_dokumen d
                     INNER JOIN pengadaan_kontrak k ON k.id_kontrak = d.id_kontrak
                     WHERE d.id_dokumen = ? LIMIT 1'
                );
            }
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($row)) {
                return self::errorResult(404, 'Berkas PDF arsip pengadaan tidak ditemukan.');
            }
            if ($row['deleted_at'] !== null && $role !== 'administrator') {
                return self::errorResult(403, 'Paket kontrak ini sudah dibatalkan; berkas hanya dapat diakses Administrator.');
            }
            $filePdf = (string) ($row['file_pdf'] ?? '');
            $path = self::resolveSafePath('pengadaan_arsip', $filePdf);
            if ($path === null) {
                return self::errorResult(404, 'Berkas PDF arsip pengadaan tidak ditemukan.');
            }
            return [
                'status' => 200,
                'path' => $path,
                'filename' => SecurityHelper::sanitizeFilename(basename($path)),
                'disposition' => $disposition,
                'cache' => 'private, max-age=300',
                'error' => null,
            ];
        }

        if ($scope === 'pengadaan_rekanan') {
            if ($user === null) {
                return self::errorResult(403, 'Silakan login untuk mengakses berkas legalitas penyedia.');
            }
            if (!self::canAccessModule($user, 'pengadaan', ['administrator', 'pengadaan'])) {
                return self::errorResult(403, 'Anda tidak berwenang mengakses berkas legalitas penyedia.');
            }
            if ($id <= 0) {
                return self::errorResult(404, 'ID dokumen penyedia tidak valid.');
            }
            $stmt = $db->prepare('SELECT file_path FROM pengadaan_rekanan_dokumen WHERE id_arsip_rek = ? LIMIT 1');
            $stmt->execute([$id]);
            $filePath = (string) ($stmt->fetchColumn() ?: '');
            $path = self::resolveSafePath('pengadaan_rekanan', $filePath);
            if ($path === null) {
                return self::errorResult(404, 'Berkas PDF legalitas penyedia tidak ditemukan.');
            }
            return [
                'status' => 200,
                'path' => $path,
                'filename' => SecurityHelper::sanitizeFilename(basename($path)),
                'disposition' => $disposition,
                'cache' => 'private, max-age=300',
                'error' => null,
            ];
        }

        if ($scope === 'pengadaan_dokumentasi') {
            if ($user === null) {
                return self::errorResult(403, 'Silakan login untuk mengakses foto dokumentasi pengadaan.');
            }
            $role = (string) ($user['role'] ?? '');
            if (!self::canAccessModule($user, 'pengadaan', ['administrator', 'pengadaan'])) {
                return self::errorResult(403, 'Anda tidak berwenang mengakses foto dokumentasi pengadaan.');
            }
            if ($id <= 0) {
                return self::errorResult(404, 'ID foto dokumentasi tidak valid.');
            }
            $stmt = $db->prepare(
                'SELECT g.file_path, k.deleted_at
                 FROM pengadaan_dokumentasi g
                 INNER JOIN pengadaan_kontrak k ON k.id_kontrak = g.id_kontrak
                 WHERE g.id_foto = ? LIMIT 1'
            );
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($row)) {
                return self::errorResult(404, 'Berkas foto dokumentasi tidak ditemukan.');
            }
            if ($row['deleted_at'] !== null && $role !== 'administrator') {
                return self::errorResult(403, 'Paket kontrak ini sudah dibatalkan; foto dokumentasi hanya dapat diakses Administrator.');
            }
            $filePath = (string) ($row['file_path'] ?? '');
            $path = self::resolveSafePath('pengadaan_dokumentasi', $filePath);
            if ($path === null) {
                return self::errorResult(404, 'Berkas foto dokumentasi tidak ditemukan.');
            }
            return [
                'status' => 200,
                'path' => $path,
                'filename' => SecurityHelper::sanitizeFilename(basename($path)),
                'disposition' => $disposition,
                'cache' => 'private, max-age=300',
                'error' => null,
            ];
        }

        if ($scope === 'doc') {
            $doc = null;
            if ($hash !== '') {
                $stmt = $db->prepare(
                    'SELECT id_doc, id_user, kategori, visibility, skkaad, file_path, file_hash, signed_file_hash
                     FROM documents
                     WHERE file_hash = ? OR signed_file_hash = ?
                     LIMIT 1'
                );
                $stmt->execute([$hash, $hash]);
                $row = $stmt->fetch();
                $doc = is_array($row) ? $row : null;
                if ($doc === null) {
                    return self::errorResult(404, 'Dokumen untuk kode QR tersebut tidak ditemukan.');
                }
            } elseif ($id > 0) {
                $stmt = $db->prepare(
                    'SELECT id_doc, id_user, kategori, visibility, skkaad, file_path, file_hash, signed_file_hash
                     FROM documents
                     WHERE id_doc = ?
                     LIMIT 1'
                );
                $stmt->execute([$id]);
                $row = $stmt->fetch();
                $doc = is_array($row) ? $row : null;
                if ($doc === null) {
                    return self::errorResult(404, 'Dokumen tidak ditemukan.');
                }
            } else {
                return self::errorResult(400, 'Parameter dokumen tidak lengkap.');
            }

            $linkedToSppd = false;
            if ($hash === '' && $user !== null) {
                self::ensurePermissionService();
                $needsSppdCheck = (($user['role'] ?? '') === 'keuangan')
                    || (PermissionService::hasCustomPermissions($user) && PermissionService::can($user, 'keuangan', 'view'));
                if ($needsSppdCheck) {
                    $linkStmt = $db->prepare('SELECT 1 FROM sppd_perjalanan WHERE id_doc = ? LIMIT 1');
                    $linkStmt->execute([(int) $doc['id_doc']]);
                    $linkedToSppd = ($linkStmt->fetchColumn() !== false);
                }
            }

            if (!self::authorizeDocument($doc, $user, $hash !== '' ? $hash : null, $linkedToSppd)) {
                return self::errorResult(403, 'Anda tidak memiliki izin untuk membuka dokumen ini.');
            }

            if ($hash !== '') {
                $hasSignedHash = trim((string) ($doc['signed_file_hash'] ?? '')) !== '';
                if (!$hasSignedHash) {
                    $sigChk = $db->prepare("SELECT 1 FROM doc_signers WHERE id_doc = ? AND status = 'signed' LIMIT 1");
                    $sigChk->execute([(int) $doc['id_doc']]);
                    if ($sigChk->fetchColumn() === false) {
                        return self::errorResult(404, 'Tanda tangan QR dokumen ini tidak aktif atau telah dibatalkan.');
                    }
                }
            }

            $filePath = (string) ($doc['file_path'] ?? '');
            $resolvedPath = null;

            if ($cleanVariant === 'signed') {
                $resolvedPath = self::resolveSafePath('doc_signed', 'SIGNED_' . $filePath)
                    ?? self::resolveSafePath('doc_signed', $filePath);
            } elseif ($cleanVariant === 'asli') {
                $resolvedPath = self::resolveSafePath('doc_asli', $filePath);
            } else {
                // Default inline/download: prefer signed PDF if present, fallback to asli
                $resolvedPath = self::resolveSafePath('doc_signed', 'SIGNED_' . $filePath)
                    ?? self::resolveSafePath('doc_signed', $filePath)
                    ?? self::resolveSafePath('doc_asli', $filePath);
            }

            if ($resolvedPath === null) {
                return self::errorResult(404, 'Berkas fisik dokumen tidak ditemukan.');
            }

            return [
                'status' => 200,
                'path' => $resolvedPath,
                'filename' => SecurityHelper::sanitizeFilename(basename($resolvedPath)),
                'disposition' => $disposition,
                'cache' => $hash !== '' ? 'public, max-age=300' : 'private, max-age=300',
                'error' => null,
            ];
        }

        if ($scope === 'surat_dinas_foto') {
            self::ensurePermissionService();
            $role = (string) ($user['role'] ?? '');
            $hasCustom = $user !== null && PermissionService::hasCustomPermissions($user);
            if (
                $user === null
                || (!$hasCustom && !in_array($role, ['administrator', 'admin'], true))
                || ($hasCustom && !PermissionService::can($user, 'arsip', 'view'))
                || ($hasCustom && in_array($role, ['keuangan', 'pengadaan'], true) && !PermissionService::can($user, 'arsip', 'edit'))
            ) {
                return self::errorResult(403, 'Anda tidak berwenang melihat foto dokumentasi surat dinas.');
            }
            $fileReq = basename(str_replace('\\', '/', trim((string) ($_GET['file'] ?? ''))));
            if ($id <= 0 || $fileReq === '' || $fileReq === '.' || $fileReq === '..') {
                return self::errorResult(404, 'Berkas foto tidak valid.');
            }
            $stmt = $db->prepare('SELECT form_payload_json, blocks_json FROM surat_dinas WHERE id_surat_dinas = ? LIMIT 1');
            $stmt->execute([$id]);
            $sdRow = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($sdRow)) {
                return self::errorResult(404, 'Surat dinas tidak ditemukan.');
            }
            $combined = (string) ($sdRow['form_payload_json'] ?? '') . ' ' . (string) ($sdRow['blocks_json'] ?? '');
            if (!str_contains($combined, $fileReq)) {
                return self::errorResult(403, 'Berkas foto tidak terhubung dengan surat dinas ini.');
            }
            $path = self::resolveSafePath('surat_dinas_foto', $fileReq);
            if ($path === null) {
                return self::errorResult(404, 'Berkas foto tidak ditemukan.');
            }
            return [
                'status' => 200,
                'path' => $path,
                'filename' => SecurityHelper::sanitizeFilename(basename($path)),
                'disposition' => 'inline',
                'cache' => 'private, max-age=300',
                'error' => null,
            ];
        }

        if ($scope === 'surat_dinas_qr') {
            self::ensurePermissionService();
            $role = (string) ($user['role'] ?? '');
            $hasCustom = $user !== null && PermissionService::hasCustomPermissions($user);
            if (
                $user === null
                || (!$hasCustom && !in_array($role, ['administrator', 'admin'], true))
                || ($hasCustom && !PermissionService::can($user, 'arsip', 'view'))
                || ($hasCustom && in_array($role, ['keuangan', 'pengadaan'], true) && !PermissionService::can($user, 'arsip', 'edit'))
            ) {
                return self::errorResult(403, 'Anda tidak berwenang melihat QR surat dinas.');
            }
            if ($id <= 0) {
                return self::errorResult(404, 'Surat dinas tidak ditemukan.');
            }
            $stmt = $db->prepare("SELECT qr_token FROM surat_dinas WHERE id_surat_dinas = ? AND ttd_mode = 'qr_esar' LIMIT 1");
            $stmt->execute([$id]);
            $qrToken = strtolower(trim((string) ($stmt->fetchColumn() ?: '')));
            if (preg_match('/^[a-f0-9]{64}$/', $qrToken) !== 1) {
                return self::errorResult(404, 'Token QR surat dinas belum tersedia.');
            }
            $qrDir = UPLOADS_DIR . '/surat_dinas_qr';
            if (!is_dir($qrDir)) {
                @mkdir($qrDir, 0750, true);
            }
            $qrPath = $qrDir . '/' . $qrToken . '.png';
            if (!is_file($qrPath) || filesize($qrPath) === 0) {
                require_once (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__)) . '/services/QrSignService.php';
                $qrSvc = new QrSignService($db);
                $qrSvc->generateStandaloneQrPng($qrSvc->buildSuratDinasValidationUrl($qrToken), $qrPath);
            }
            if (!is_file($qrPath)) {
                return self::errorResult(500, 'Gagal menyiapkan gambar QR.');
            }
            return [
                'status' => 200,
                'path' => $qrPath,
                'filename' => 'qr_surat_' . $id . '.png',
                'disposition' => 'inline',
                'cache' => 'private, max-age=300',
                'error' => null,
            ];
        }

        return self::errorResult(404, 'Scope berkas tidak dikenali.');
    }

    public function serve(): void
    {
        $scope = strtolower(trim((string) ($_GET['scope'] ?? '')));
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $variant = (string) ($_GET['variant'] ?? 'inline');
        $qrHash = isset($_GET['hash']) ? (string) $_GET['hash'] : null;
        $assetType = strtolower(trim((string) ($_GET['type'] ?? 'logo')));
        $isHistory = ((string) ($_GET['history'] ?? '') === '1');

        $user = AuthHelper::user();
        $cleanHash = ($qrHash !== null) ? strtolower(trim($qrHash)) : '';

        $result = self::authorizeAndResolve(
            $scope,
            $id,
            $variant,
            $qrHash,
            $user,
            Database::pdo(),
            $assetType,
            $isHistory
        );

        if ($result['status'] !== 200 || $result['path'] === null) {
            Router::renderError(
                $result['status'],
                $result['status'] === 403 ? 'Akses Berkas Ditolak' : 'Berkas Tidak Ditemukan',
                $result['error'] ?? 'Permintaan berkas tidak dapat dipenuhi.',
                false
            );
            return;
        }

        // Log deduplicated digital access only for authenticated internal document views (never anonymous QR / bulk ZIP)
        $isHead = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'HEAD';
        if (!$isHead && $scope === 'doc' && $user !== null && $cleanHash === '' && $id > 0) {
            try {
                if (!class_exists('ArsipLayananModel')) {
                    $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
                    $layananFile = $root . '/models/ArsipLayananModel.php';
                    if (is_file($layananFile)) {
                        require_once $layananFile;
                    }
                }
                if (class_exists('ArsipLayananModel')) {
                    $logUserId = (int) ($user['id_user'] ?? 0);
                    $logUserName = (string) ($user['nama_lengkap'] ?? $user['username'] ?? 'Pengguna');
                    (new ArsipLayananModel(Database::pdo()))->logDigitalAccess($id, $logUserId, $logUserName);
                }
            } catch (Throwable $e) {
                error_log('[FileViewController::logDigitalAccess] ' . $e->getMessage());
            }
        }

        $absPath = $result['path'];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) ($finfo->file($absPath) ?: 'application/octet-stream');

        // Whitelist safe inline MIME types; force download for anything unexpected
        $inlineSafeMimes = ['application/pdf', 'image/png', 'image/jpeg', 'image/webp', 'image/gif'];
        $disposition = in_array($mime, $inlineSafeMimes, true) ? $result['disposition'] : 'attachment';

        if (!headers_sent()) {
            header('Content-Type: ' . $mime);
            header('Content-Length: ' . (string) filesize($absPath));
            header('Content-Disposition: ' . $disposition . '; filename="' . $result['filename'] . '"');
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: ' . $result['cache']);
        }

        if (!$isHead) {
            readfile($absPath);
        }
        exit;
    }

    /**
     * @return array{status: int, path: ?string, filename: ?string, disposition: string, cache: string, error: string}
     */
    private static function errorResult(int $status, string $error): array
    {
        return [
            'status' => $status,
            'path' => null,
            'filename' => null,
            'disposition' => 'inline',
            'cache' => 'no-store',
            'error' => $error,
        ];
    }
}
