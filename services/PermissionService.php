<?php
declare(strict_types=1);

/**
 * Granular Per-Module RBAC service.
 * 7 modules x 4 levels (none, readonly, edit, full).
 * Existing roles provide quick presets; users.permissions_json stores per-user overrides.
 */
final class PermissionService
{
    public const MODULES = [
        'arsip' => 'Arsip & Persuratan',
        'kepegawaian' => 'Kepegawaian (Cuti)',
        'keuangan' => 'Keuangan (E-SPPD)',
        'pengadaan' => 'Pengadaan Barang & Jasa',
        'laporan' => 'Laporan & Cetak',
        'master' => 'Master Data',
        'sistem' => 'Sistem & Pengaturan',
    ];

    public const LEVELS = [
        'none' => 'Tidak Ada',
        'readonly' => 'Lihat Saja',
        'edit' => 'Lihat & Edit',
        'full' => 'Penuh (+ Hapus)',
    ];

    private const LEVEL_RANK = [
        'none' => 0,
        'readonly' => 1,
        'edit' => 2,
        'full' => 3,
    ];

    private const ACTION_MIN_RANK = [
        'view' => 1,
        'edit' => 2,
        'delete' => 3,
    ];

    /**
     * Default permission matrix preset per built-in role.
     *
     * @return array<string, string>
     */
    public static function rolePreset(string $role): array
    {
        return match ($role) {
            'administrator' => [
                'arsip' => 'full',
                'kepegawaian' => 'full',
                'keuangan' => 'full',
                'pengadaan' => 'full',
                'laporan' => 'full',
                'master' => 'full',
                'sistem' => 'full',
            ],
            'admin' => [
                'arsip' => 'full',
                'kepegawaian' => 'none',
                'keuangan' => 'none',
                'pengadaan' => 'none',
                'laporan' => 'full',
                'master' => 'full',
                'sistem' => 'none',
            ],
            'kepegawaian' => [
                'arsip' => 'none',
                'kepegawaian' => 'full',
                'keuangan' => 'none',
                'pengadaan' => 'none',
                'laporan' => 'full',
                'master' => 'edit',
                'sistem' => 'none',
            ],
            'keuangan' => [
                'arsip' => 'readonly',
                'kepegawaian' => 'none',
                'keuangan' => 'full',
                'pengadaan' => 'none',
                'laporan' => 'full',
                'master' => 'edit',
                'sistem' => 'none',
            ],
            'pengadaan' => [
                'arsip' => 'readonly',
                'kepegawaian' => 'none',
                'keuangan' => 'none',
                'pengadaan' => 'full',
                'laporan' => 'full',
                'master' => 'edit',
                'sistem' => 'none',
            ],
            default => array_fill_keys(array_keys(self::MODULES), 'none'),
        };
    }

    /**
     * Sanitize an incoming permissions map against known modules and levels.
     *
     * @param mixed $raw
     * @return array<string, string>
     */
    public static function sanitizePermissions(mixed $raw): array
    {
        if (is_string($raw)) {
            $trimmed = trim($raw);
            if ($trimmed === '') {
                return [];
            }
            $decoded = json_decode($trimmed, true);
            if (!is_array($decoded)) {
                return [];
            }
            $raw = $decoded;
        }
        if (!is_array($raw)) {
            return [];
        }

        $clean = [];
        foreach (self::MODULES as $modKey => $_label) {
            if (!array_key_exists($modKey, $raw)) {
                continue;
            }
            $lvl = strtolower(trim((string) $raw[$modKey]));
            if (isset(self::LEVELS[$lvl])) {
                $clean[$modKey] = $lvl;
            }
        }
        return $clean;
    }

    /**
     * Returns true when the user record carries valid custom per-module permission overrides.
     *
     * @param array<string, mixed>|null $user
     */
    public static function hasCustomPermissions(?array $user): bool
    {
        if (!is_array($user)) {
            return false;
        }
        $raw = $user['permissions_json'] ?? null;
        if (is_array($raw)) {
            return self::sanitizePermissions($raw) !== [];
        }
        if (is_string($raw) && trim($raw) !== '') {
            return self::sanitizePermissions($raw) !== [];
        }
        return false;
    }

    /**
     * Resolve effective permission matrix for a user row (role preset + custom JSON overrides).
     *
     * @param array<string, mixed>|null $user
     * @return array<string, string>
     */
    public static function resolveForUser(?array $user): array
    {
        if (!is_array($user)) {
            return array_fill_keys(array_keys(self::MODULES), 'none');
        }
        $role = (string) ($user['role'] ?? '');
        $matrix = self::rolePreset($role);
        $overrides = self::sanitizePermissions($user['permissions_json'] ?? null);

        foreach ($overrides as $mod => $lvl) {
            $matrix[$mod] = $lvl;
        }
        return $matrix;
    }

    /**
     * Check whether a user can perform view/edit/delete on a module.
     *
     * @param array<string, mixed>|null $user
     */
    public static function can(?array $user, string $module, string $action = 'view'): bool
    {
        if ($module === 'public') {
            return true;
        }
        if ($user === null) {
            return false;
        }
        if ($module === 'auth') {
            return true;
        }
        if (!isset(self::MODULES[$module])) {
            return false;
        }
        $minRank = self::ACTION_MIN_RANK[$action] ?? 99;
        $matrix = self::resolveForUser($user);
        $userLevel = $matrix[$module] ?? 'none';
        $userRank = self::LEVEL_RANK[$userLevel] ?? 0;

        return $userRank >= $minRank;
    }

    /**
     * Check if a user satisfies a classified route entry (primary module OR any alt_module),
     * enforcing administrator-only guards and domain isolation for shared master/laporan hubs.
     *
     * @param array<string, mixed>|null $user
     * @param array{module: string, perm: string, alt_modules: list<string>, domain?: string, admin_only?: bool} $classified
     */
    public static function canAccessClassified(?array $user, array $classified): bool
    {
        $module = $classified['module'];
        $perm = $classified['perm'];
        if ($module === 'public') {
            return true;
        }
        if ($module === 'auth') {
            return $user !== null;
        }
        if ($user === null) {
            return false;
        }

        $role = (string) ($user['role'] ?? '');
        if (!empty($classified['admin_only']) && $role !== 'administrator') {
            return false;
        }

        $domain = (string) ($classified['domain'] ?? '');
        if (in_array($module, ['master', 'laporan'], true) && $domain !== '') {
            $domainOk = ($role === 'administrator');
            if (!$domainOk) {
                $domainAction = ($domain === 'arsip' && in_array($role, ['keuangan', 'pengadaan'], true))
                    ? 'edit'
                    : 'view';
                if (self::can($user, $domain, $domainAction)) {
                    $domainOk = true;
                } else {
                    foreach ($classified['alt_modules'] as $alt) {
                        $altAction = ($alt === 'arsip' && in_array($role, ['keuangan', 'pengadaan'], true))
                            ? 'edit'
                            : 'view';
                        if (self::can($user, $alt, $altAction)) {
                            $domainOk = true;
                            break;
                        }
                    }
                }
            }
            if (!$domainOk) {
                return false;
            }
        }

        if (self::can($user, $module, $perm)) {
            return true;
        }
        foreach ($classified['alt_modules'] as $alt) {
            $altAction = ($alt === 'arsip' && in_array($role, ['keuangan', 'pengadaan'], true) && $module === 'arsip' && $perm === 'view')
                ? 'edit'
                : $perm;
            if (self::can($user, $alt, $altAction)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Return compact human summary badges for a user's module permissions.
     *
     * @param array<string, mixed> $user
     * @return list<array{module: string, label: string, level: string, level_label: string}>
     */
    public static function summarize(array $user): array
    {
        $matrix = self::resolveForUser($user);
        $shortLabels = [
            'arsip' => 'Arsip',
            'kepegawaian' => 'Kepeg.',
            'keuangan' => 'Keu.',
            'pengadaan' => 'PBJ',
            'laporan' => 'Laporan',
            'master' => 'Master',
            'sistem' => 'Sistem',
        ];
        $out = [];
        foreach (self::MODULES as $mod => $fullLabel) {
            $lvl = $matrix[$mod] ?? 'none';
            if ($lvl === 'none') {
                continue;
            }
            $out[] = [
                'module' => $mod,
                'label' => $shortLabels[$mod] ?? $fullLabel,
                'level' => $lvl,
                'level_label' => self::LEVELS[$lvl] ?? $lvl,
            ];
        }
        return $out;
    }

    /**
     * Classify every registered route (page / action / api) to module + required level + alt_modules.
     *
     * @param array<string, mixed>|null $get
     * @param array<string, mixed>|null $post
     * @return array{module: string, perm: string, alt_modules: list<string>}
     */
    public static function classifyRoute(string $channel, string $key, ?array $get = null, ?array $post = null): array
    {
        $get = $get ?? $_GET;
        $post = $post ?? $_POST;

        // Public & authenticated-only shared routes
        if (in_array($key, ['landing', 'login', 'cek_login', 'validasi_qr', 'file_view'], true)) {
            return ['module' => 'public', 'perm' => 'view', 'alt_modules' => []];
        }
        if (in_array($key, ['dashboard', 'profil', 'profil_update', 'profil_password', 'logout', 'set_active_year'], true)) {
            return ['module' => 'auth', 'perm' => 'view', 'alt_modules' => []];
        }

        // Dynamic canvas routes depend on doc_type
        if (in_array($key, ['doc_canvas', 'canvas_save', 'canvas_reset', 'canvas_export_docx', 'canvas_export_pdf'], true)) {
            $docType = strtolower(trim((string) ($post['doc_type'] ?? $get['doc_type'] ?? '')));
            $perm = match ($key) {
                'canvas_save' => 'edit',
                'canvas_reset' => 'edit',
                default => 'view',
            };
            if ($docType === 'cuti') {
                return ['module' => 'kepegawaian', 'perm' => $perm, 'alt_modules' => []];
            }
            if (in_array($docType, ['arsip_ba_pemindahan', 'surat_dinas'], true)) {
                return ['module' => 'arsip', 'perm' => $perm, 'alt_modules' => []];
            }
            if ($docType === 'administrasi_tpl') {
                return ['module' => 'master', 'perm' => $perm, 'alt_modules' => ['arsip']];
            }
            if (str_starts_with($docType, 'sppd_')) {
                return ['module' => 'keuangan', 'perm' => $perm, 'alt_modules' => []];
            }
            if ($docType === 'pengadaan_tpl') {
                return ['module' => 'master', 'perm' => $perm, 'alt_modules' => ['pengadaan']];
            }
            if (str_starts_with($docType, 'pengadaan_')) {
                return ['module' => 'pengadaan', 'perm' => $perm, 'alt_modules' => []];
            }
            return [
                'module' => 'arsip',
                'perm' => $perm,
                'alt_modules' => ['kepegawaian', 'keuangan', 'pengadaan', 'master'],
            ];
        }

        // Map pages
        if ($channel === 'page') {
            return match ($key) {
                // Sistem
                'sistem', 'data_user', 'pengaturan', 'backup_restore' => ['module' => 'sistem', 'perm' => 'view', 'alt_modules' => []],
                'tambah_user', 'edit_user' => ['module' => 'sistem', 'perm' => 'edit', 'alt_modules' => []],

                // Master Data (including consolidated Master Keuangan, Penyedia & Template)
                'data_pejabat' => ['module' => 'master', 'perm' => 'view', 'alt_modules' => ['arsip', 'pengadaan'], 'domain' => 'arsip'],
                'data_pegawai' => ['module' => 'master', 'perm' => 'view', 'alt_modules' => ['kepegawaian', 'keuangan'], 'domain' => 'kepegawaian'],
                'master_kategori' => ['module' => 'master', 'perm' => 'view', 'alt_modules' => ['arsip'], 'domain' => 'arsip'],
                'data_hari_libur', 'hari_libur' => ['module' => 'master', 'perm' => 'view', 'alt_modules' => ['kepegawaian'], 'domain' => 'kepegawaian'],
                'master_keuangan', 'master_mak', 'master_sbu' => ['module' => 'master', 'perm' => 'view', 'alt_modules' => ['keuangan'], 'domain' => 'keuangan'],
                'pengadaan_penyedia', 'pengadaan_penyedia_detail' => ['module' => 'master', 'perm' => 'view', 'alt_modules' => ['pengadaan'], 'domain' => 'pengadaan'],
                'pengadaan_template' => ['module' => 'master', 'perm' => 'view', 'alt_modules' => ['pengadaan'], 'domain' => 'pengadaan'],
                'administrasi_template' => ['module' => 'master', 'perm' => 'view', 'alt_modules' => ['arsip'], 'domain' => 'arsip'],
                'pengadaan_template_edit', 'pengadaan_template_add' => ['module' => 'master', 'perm' => 'edit', 'alt_modules' => ['pengadaan', 'arsip'], 'domain' => 'pengadaan'],

                // Arsip & Persuratan
                'penomoran_surat' => ['module' => 'arsip', 'perm' => 'view', 'alt_modules' => ['keuangan', 'pengadaan']],
                'pengadaan_penomoran' => ['module' => 'pengadaan', 'perm' => 'view', 'alt_modules' => ['arsip']],
                'surat_dinas' => ['module' => 'arsip', 'perm' => 'view', 'alt_modules' => []],
                'surat_dinas_form' => ['module' => 'arsip', 'perm' => 'edit', 'alt_modules' => []],
                'input_arsip' => ['module' => 'arsip', 'perm' => 'edit', 'alt_modules' => []],
                'edit_dokumen', 'form_ttd' => ['module' => 'arsip', 'perm' => 'edit', 'alt_modules' => []],
                'data_dokumen', 'surat_arsip', 'arsip_aktif', 'arsip_inaktif',
                'arsip_berkas', 'arsip_berkas_detail', 'arsip_layanan',
                'arsip_pemindahan', 'arsip_pemindahan_detail', 'cetak_lampiran_pemindahan',
                'tanda_tangan', 'tools_pdf' => ['module' => 'arsip', 'perm' => 'view', 'alt_modules' => []],

                // Kepegawaian
                'input_cuti', 'edit_cuti' => ['module' => 'kepegawaian', 'perm' => 'edit', 'alt_modules' => []],
                'riwayat_cuti', 'rekap_cuti', 'cetak_cuti' => ['module' => 'kepegawaian', 'perm' => 'view', 'alt_modules' => []],

                // Keuangan
                'sppd_form' => ['module' => 'keuangan', 'perm' => 'edit', 'alt_modules' => []],
                'keuangan_dashboard', 'sppd_list', 'sppd_detail', 'sppd_arsip' => ['module' => 'keuangan', 'perm' => 'view', 'alt_modules' => []],

                // Pengadaan
                'pengadaan_kontrak_form' => ['module' => 'pengadaan', 'perm' => 'edit', 'alt_modules' => []],
                'pengadaan_dashboard', 'pengadaan_kelengkapan',
                'pengadaan_kontrak', 'pengadaan_kontrak_detail', 'pengadaan_kontrak_dibatalkan' => ['module' => 'pengadaan', 'perm' => 'view', 'alt_modules' => []],

                // Laporan
                'laporan' => ['module' => 'laporan', 'perm' => 'view', 'alt_modules' => []],
                'laporan_arsip',
                'cetak_daftar_berkas', 'cetak_daftar_isi_berkas', 'cetak_rekap_aski',
                'cetak_laporan_arsip', 'cetak_laporan_tahunan', 'cetak_buku_registrasi' => ['module' => 'laporan', 'perm' => 'view', 'alt_modules' => [], 'domain' => 'arsip'],
                'laporan_kepegawaian', 'cetak_laporan_kepegawaian', 'laporan_cuti', 'cetak_laporan_cuti' => ['module' => 'laporan', 'perm' => 'view', 'alt_modules' => [], 'domain' => 'kepegawaian'],
                'laporan_keuangan', 'cetak_laporan_keuangan', 'laporan_keuangan_export_xlsx' => ['module' => 'laporan', 'perm' => 'view', 'alt_modules' => [], 'domain' => 'keuangan'],
                'laporan_pengadaan', 'cetak_laporan_pengadaan', 'laporan_pengadaan_excel' => ['module' => 'laporan', 'perm' => 'view', 'alt_modules' => [], 'domain' => 'pengadaan'],

                default => ['module' => '', 'perm' => 'view', 'alt_modules' => []],
            };
        }

        // Map API routes
        if ($channel === 'api') {
            return match ($key) {
                'ai_test_connection' => ['module' => 'sistem', 'perm' => 'edit', 'alt_modules' => []],
                'pengadaan_template_ai_suggest' => ['module' => 'master', 'perm' => 'edit', 'alt_modules' => ['pengadaan', 'arsip']],
                'surat_dinas_nomor_unused', 'surat_dinas_preview_html' => ['module' => 'arsip', 'perm' => 'view', 'alt_modules' => []],
                'surat_dinas_canvas_save', 'surat_dinas_canvas_resync' => ['module' => 'arsip', 'perm' => 'edit', 'alt_modules' => []],
                'mak_import_rkks_preview', 'sbu_import_sbm_preview' => ['module' => 'master', 'perm' => 'edit', 'alt_modules' => ['keuangan']],
                'pegawai_search_arsip' => ['module' => 'arsip', 'perm' => 'view', 'alt_modules' => ['sistem', 'master', 'kepegawaian']],
                'jra_recommend', 'klasifikasi_search', 'berkas_search' => ['module' => 'arsip', 'perm' => 'view', 'alt_modules' => ['master']],
                'pengadaan_nomor_unused' => ['module' => 'pengadaan', 'perm' => 'view', 'alt_modules' => ['arsip']],
                'pengadaan_mak_search' => ['module' => 'pengadaan', 'perm' => 'view', 'alt_modules' => ['master']],
                'pengadaan_foto_list' => ['module' => 'pengadaan', 'perm' => 'view', 'alt_modules' => []],
                'pengadaan_foto_upload', 'pengadaan_foto_caption' => ['module' => 'pengadaan', 'perm' => 'edit', 'alt_modules' => []],
                'pengadaan_foto_delete' => ['module' => 'pengadaan', 'perm' => 'delete', 'alt_modules' => []],
                default => ['module' => '', 'perm' => 'view', 'alt_modules' => []],
            };
        }

        // Map action routes
        return match ($key) {
            // Sistem
            'user_store', 'user_update', 'user_reset_password',
            'pengaturan_update', 'backup_db', 'backup_file' => ['module' => 'sistem', 'perm' => 'edit', 'alt_modules' => []],
            'user_delete' => ['module' => 'sistem', 'perm' => 'delete', 'alt_modules' => [], 'admin_only' => true],
            'backup_restore_run' => ['module' => 'sistem', 'perm' => 'delete', 'alt_modules' => [], 'admin_only' => true],

            // Master Data: Pejabat, Pegawai, Kategori/JRA, Hari Libur, Acuan
            'pejabat_store', 'pejabat_update' => ['module' => 'master', 'perm' => 'edit', 'alt_modules' => ['arsip'], 'domain' => 'arsip'],
            'pejabat_delete' => ['module' => 'master', 'perm' => 'delete', 'alt_modules' => ['arsip'], 'domain' => 'arsip'],
            'jenis_naskah_store', 'jenis_naskah_update',
            'klasifikasi_store', 'klasifikasi_update',
            'jra_store', 'jra_update' => ['module' => 'master', 'perm' => 'edit', 'alt_modules' => ['arsip'], 'domain' => 'arsip'],
            'jenis_naskah_delete', 'klasifikasi_delete', 'jra_delete' => ['module' => 'master', 'perm' => 'delete', 'alt_modules' => ['arsip'], 'domain' => 'arsip'],
            'pegawai_store', 'pegawai_import', 'pegawai_bulk_tmt' => ['module' => 'master', 'perm' => 'edit', 'alt_modules' => ['kepegawaian'], 'domain' => 'kepegawaian'],
            'pegawai_update' => ['module' => 'master', 'perm' => 'edit', 'alt_modules' => ['kepegawaian', 'keuangan'], 'domain' => 'kepegawaian'],
            'pegawai_delete' => ['module' => 'master', 'perm' => 'delete', 'alt_modules' => ['kepegawaian'], 'domain' => 'kepegawaian'],
            'pegawai_export' => ['module' => 'master', 'perm' => 'view', 'alt_modules' => ['kepegawaian', 'keuangan'], 'domain' => 'kepegawaian'],
            'download_template_pegawai' => ['module' => 'master', 'perm' => 'view', 'alt_modules' => ['kepegawaian'], 'domain' => 'kepegawaian'],
            'hari_libur_store', 'hari_libur_update' => ['module' => 'master', 'perm' => 'edit', 'alt_modules' => ['kepegawaian'], 'domain' => 'kepegawaian'],
            'hari_libur_delete' => ['module' => 'master', 'perm' => 'delete', 'alt_modules' => ['kepegawaian'], 'domain' => 'kepegawaian'],
            'acuan_upload' => ['module' => 'master', 'perm' => 'edit', 'alt_modules' => ['arsip', 'keuangan', 'pengadaan']],
            'acuan_delete' => ['module' => 'master', 'perm' => 'delete', 'alt_modules' => ['arsip', 'keuangan', 'pengadaan']],

            // Master Keuangan (SBU, MAK, DIPA)
            'mak_store', 'mak_update', 'mak_import_rkks',
            'sbu_store', 'sbu_update', 'sbu_import_sbm',
            'dipa_store', 'dipa_update' => ['module' => 'master', 'perm' => 'edit', 'alt_modules' => ['keuangan'], 'domain' => 'keuangan'],
            'mak_delete', 'sbu_delete', 'dipa_delete' => ['module' => 'master', 'perm' => 'delete', 'alt_modules' => ['keuangan'], 'domain' => 'keuangan'],

            // Master Pengadaan & Administrasi (Penyedia & Template Dokumen)
            'pengadaan_penyedia_store', 'pengadaan_penyedia_update',
            'pengadaan_penyedia_doc_store', 'pengadaan_penyedia_doc_update' => ['module' => 'master', 'perm' => 'edit', 'alt_modules' => ['pengadaan'], 'domain' => 'pengadaan'],
            'pengadaan_template_update', 'pengadaan_template_store',
            'pengadaan_template_duplicate', 'pengadaan_template_meta',
            'pengadaan_template_import' => ['module' => 'master', 'perm' => 'edit', 'alt_modules' => ['pengadaan', 'arsip'], 'domain' => 'pengadaan'],
            'pengadaan_penyedia_delete', 'pengadaan_penyedia_doc_delete' => ['module' => 'master', 'perm' => 'delete', 'alt_modules' => ['pengadaan'], 'domain' => 'pengadaan'],
            'pengadaan_template_delete', 'pengadaan_template_reset' => ['module' => 'master', 'perm' => 'delete', 'alt_modules' => ['pengadaan', 'arsip'], 'domain' => 'pengadaan'],
            'pengadaan_template_export' => ['module' => 'master', 'perm' => 'view', 'alt_modules' => ['pengadaan', 'arsip'], 'domain' => 'pengadaan'],

            // Arsip & Persuratan
            'surat_dinas_store', 'surat_dinas_update', 'surat_dinas_arsipkan' => ['module' => 'arsip', 'perm' => 'edit', 'alt_modules' => []],
            'surat_dinas_delete' => ['module' => 'arsip', 'perm' => 'delete', 'alt_modules' => []],
            'penomoran_generate' => ['module' => 'arsip', 'perm' => 'edit', 'alt_modules' => ['pengadaan']],
            'penomoran_delete', 'penomoran_bulk_delete' => ['module' => 'arsip', 'perm' => 'delete', 'alt_modules' => ['pengadaan']],
            'arsip_store', 'arsip_update', 'arsip_extend_retention',
            'berkas_store', 'berkas_update', 'berkas_tutup', 'berkas_buka',
            'berkas_assign_doc', 'berkas_remove_doc', 'berkas_reorder_items',
            'berkas_renumber', 'berkas_set_penyusutan',
            'layanan_store', 'layanan_kembalikan',
            'pemindahan_store', 'pemindahan_update', 'pemindahan_sahkan',
            'proses_ttd', 'pdf_merge', 'pdf_split' => ['module' => 'arsip', 'perm' => 'edit', 'alt_modules' => []],
            'arsip_delete', 'arsip_bulk_delete', 'berkas_delete',
            'layanan_delete', 'pemindahan_delete', 'batal_ttd_qr' => ['module' => 'arsip', 'perm' => 'delete', 'alt_modules' => []],
            'berkas_purge_files' => ['module' => 'arsip', 'perm' => 'delete', 'alt_modules' => [], 'admin_only' => true],
            'arsip_bulk_zip', 'export_pemindahan_xlsx' => ['module' => 'arsip', 'perm' => 'view', 'alt_modules' => []],

            // Laporan exports
            'export_daftar_berkas_xlsx', 'export_daftar_isi_berkas_xlsx',
            'export_rekap_aski_xlsx', 'export_buku_registrasi_xlsx' => ['module' => 'laporan', 'perm' => 'view', 'alt_modules' => [], 'domain' => 'arsip'],
            'laporan_kepegawaian_export' => ['module' => 'laporan', 'perm' => 'view', 'alt_modules' => [], 'domain' => 'kepegawaian'],

            // Kepegawaian
            'cuti_store', 'cuti_update', 'cuti_approve', 'cuti_reject', 'cuti_saldo_update' => ['module' => 'kepegawaian', 'perm' => 'edit', 'alt_modules' => []],
            'cuti_delete' => ['module' => 'kepegawaian', 'perm' => 'delete', 'alt_modules' => []],

            // Keuangan
            'sppd_store', 'sppd_update', 'sppd_status', 'sptjm_update',
            'sppd_arsip_upload', 'sppd_arsip_update_meta', 'sppd_arsip_update_mekanisme',
            'sppd_arsip_reorder', 'sppd_arsip_merge_pdf' => ['module' => 'keuangan', 'perm' => 'edit', 'alt_modules' => []],
            'sppd_delete', 'sppd_arsip_delete' => ['module' => 'keuangan', 'perm' => 'delete', 'alt_modules' => []],

            // Pengadaan (operasional kontrak & berkas)
            'pengadaan_kontrak_store', 'pengadaan_kontrak_update', 'pengadaan_kontrak_restore',
            'pengadaan_dok_provision', 'pengadaan_dok_provision_all', 'pengadaan_dok_provision_termin',
            'pengadaan_dok_upload_pdf', 'pengadaan_dok_batch_upload' => ['module' => 'pengadaan', 'perm' => 'edit', 'alt_modules' => []],
            'pengadaan_kontrak_delete',
            'pengadaan_dok_delete_nomor', 'pengadaan_dok_bulk_delete_nomor',
            'pengadaan_dok_delete_pdf' => ['module' => 'pengadaan', 'perm' => 'delete', 'alt_modules' => []],
            'pengadaan_kontrak_purge' => ['module' => 'pengadaan', 'perm' => 'delete', 'alt_modules' => [], 'admin_only' => true],
            'pengadaan_dok_bulk_zip' => ['module' => 'pengadaan', 'perm' => 'view', 'alt_modules' => []],

            default => ['module' => '', 'perm' => 'view', 'alt_modules' => []],
        };
    }
}
