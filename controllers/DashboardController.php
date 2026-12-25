<?php
declare(strict_types=1);

final class DashboardController extends Controller
{
    public function index(): void
    {
        AuthHelper::requireRoles(ROLES);

        $user = AuthHelper::user() ?? [];
        $role = AuthHelper::role();
        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();

        $showArsip = in_array($role, ['administrator', 'admin'], true);
        $showCuti = in_array($role, ['administrator', 'kepegawaian'], true);
        $showKeuangan = in_array($role, ['administrator', 'keuangan'], true);
        $isAdminUtama = ($role === 'administrator');

        $arsipStats = [
            'total_dokumen' => 0,
            'aktif' => 0,
            'inaktif' => 0,
            'penomoran_belum' => 0,
            'total_pejabat' => 0,
            'recent_docs' => [],
        ];
        if ($showArsip) {
            try {
                $arsipStats['total_dokumen'] = (int) ($pdo->query('SELECT COUNT(*) FROM documents')->fetchColumn() ?: 0);
                $arsipStats['aktif'] = (int) ($pdo->query("SELECT COUNT(*) FROM documents WHERE status_retensi = 'aktif'")->fetchColumn() ?: 0);
                $arsipStats['inaktif'] = (int) ($pdo->query("SELECT COUNT(*) FROM documents WHERE status_retensi = 'inaktif'")->fetchColumn() ?: 0);
            } catch (Throwable) {
                // Keep defaults if schema differs
            }
            try {
                $arsipStats['penomoran_belum'] = (int) ($pdo->query("SELECT COUNT(*) FROM penomoran_surat WHERE status_terpakai = 'belum'")->fetchColumn() ?: 0);
            } catch (Throwable) {
            }
            try {
                $arsipStats['total_pejabat'] = (int) ($pdo->query("SELECT COUNT(*) FROM pejabat WHERE is_active = 'yes'")->fetchColumn() ?: 0);
            } catch (Throwable) {
            }
            try {
                $stmt = $pdo->query(
                    'SELECT id_doc, judul, nomor_surat, kategori, tgl_surat
                     FROM documents
                     ORDER BY id_doc DESC
                     LIMIT 5'
                );
                $arsipStats['recent_docs'] = $stmt->fetchAll();
            } catch (Throwable) {
            }
        }

        $cutiStats = [
            'total_pegawai' => 0,
            'cuti_pending' => 0,
            'cuti_approved_tahun' => 0,
            'cuti_hari_ini' => 0,
            'recent_cuti' => [],
        ];
        if ($showCuti) {
            try {
                $cutiStats['total_pegawai'] = (int) ($pdo->query('SELECT COUNT(*) FROM pegawai')->fetchColumn() ?: 0);
            } catch (Throwable) {
            }
            try {
                $cutiStats['cuti_pending'] = (int) ($pdo->query("SELECT COUNT(*) FROM cuti_permohonan WHERE status = 'pending'")->fetchColumn() ?: 0);
                $cutiStats['cuti_approved_tahun'] = (int) ($pdo->query("SELECT COUNT(*) FROM cuti_permohonan WHERE status = 'approved' AND YEAR(tgl_mulai) = YEAR(CURDATE())")->fetchColumn() ?: 0);
                $cutiStats['cuti_hari_ini'] = (int) ($pdo->query("SELECT COUNT(*) FROM cuti_permohonan WHERE status = 'approved' AND CURDATE() BETWEEN tgl_mulai AND tgl_selesai")->fetchColumn() ?: 0);
                $stmt = $pdo->query(
                    'SELECT c.id_cuti, p.nama_lengkap, c.tgl_mulai, c.tgl_selesai, c.total_hari, c.status
                     FROM cuti_permohonan c
                     INNER JOIN pegawai p ON p.id_pegawai = c.id_pegawai
                     ORDER BY c.id_cuti DESC
                     LIMIT 5'
                );
                $cutiStats['recent_cuti'] = $stmt->fetchAll();
            } catch (Throwable) {
            }
        }

        $keuanganStats = [
            'total_sppd' => 0,
            'sppd_aktif' => 0,
            'sedang_dinas' => 0,
            'total_serapan' => 0.0,
            'total_mak' => 0,
            'total_sbu' => 0,
            'recent_sppd' => [],
        ];
        if ($showKeuangan) {
            try {
                $keuanganStats['total_sppd'] = (int) ($pdo->query('SELECT COUNT(*) FROM sppd_perjalanan')->fetchColumn() ?: 0);
                $keuanganStats['sppd_aktif'] = (int) ($pdo->query("SELECT COUNT(*) FROM sppd_perjalanan WHERE status = 'aktif'")->fetchColumn() ?: 0);
                $keuanganStats['sedang_dinas'] = (int) ($pdo->query("SELECT COUNT(DISTINCT ps.id_pegawai) FROM sppd_peserta ps INNER JOIN sppd_perjalanan sp ON sp.id_sppd = ps.id_sppd WHERE sp.status IN ('aktif','selesai') AND CURDATE() BETWEEN sp.tgl_berangkat AND sp.tgl_kembali")->fetchColumn() ?: 0);
                $keuanganStats['total_serapan'] = (float) ($pdo->query("SELECT COALESCE(SUM(total_biaya), 0) FROM sppd_perjalanan WHERE status IN ('aktif','selesai') AND YEAR(tgl_berangkat) = YEAR(CURDATE())")->fetchColumn() ?: 0);
                $stmt = $pdo->query(
                    'SELECT id_sppd, nomor_spt, kategori_kegiatan, tempat_tujuan, tgl_berangkat, tgl_kembali, total_biaya, status
                     FROM sppd_perjalanan
                     ORDER BY id_sppd DESC
                     LIMIT 5'
                );
                $keuanganStats['recent_sppd'] = $stmt->fetchAll();
            } catch (Throwable) {
            }
            try {
                $keuanganStats['total_mak'] = (int) ($pdo->query("SELECT COUNT(*) FROM master_akun_mak WHERE is_active = 1")->fetchColumn() ?: 0);
                $keuanganStats['total_sbu'] = (int) ($pdo->query("SELECT COUNT(*) FROM master_sbu WHERE is_active = 1")->fetchColumn() ?: 0);
            } catch (Throwable) {
            }
        }

        $systemStats = [
            'total_users' => 0,
            'total_pejabat' => 0,
        ];
        if ($isAdminUtama) {
            try {
                $systemStats['total_users'] = (int) ($pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() ?: 0);
                $systemStats['total_pejabat'] = (int) ($pdo->query('SELECT COUNT(*) FROM pejabat')->fetchColumn() ?: 0);
            } catch (Throwable) {
            }
        }

        $this->render('dashboard/index', [
            'pageTitle' => 'Dashboard — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Dashboard',
            'breadcrumb' => 'Ringkasan operasional · ' . (ROLE_LABELS[$role] ?? ucfirst($role)),
            'settings' => $settings,
            'user' => $user,
            'role' => $role,
            'showArsip' => $showArsip,
            'showCuti' => $showCuti,
            'showKeuangan' => $showKeuangan,
            'isAdminUtama' => $isAdminUtama,
            'arsipStats' => $arsipStats,
            'cutiStats' => $cutiStats,
            'keuanganStats' => $keuanganStats,
            'systemStats' => $systemStats,
        ], 'app');
    }
}
