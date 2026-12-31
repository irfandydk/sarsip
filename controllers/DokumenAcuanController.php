<?php
declare(strict_types=1);

final class DokumenAcuanController extends Controller
{
    /**
     * Strict default-deny RBAC allowlist per document reference module.
     *
     * @return string[]
     */
    public static function allowedRolesForModul(string $modul): array
    {
        return match (trim($modul)) {
            DokumenAcuanModel::MODUL_MASTER_JRA, DokumenAcuanModel::MODUL_MASTER_KLASIFIKASI => ['administrator', 'admin'],
            DokumenAcuanModel::MODUL_MASTER_SBU, DokumenAcuanModel::MODUL_MASTER_MAK => ['administrator', 'keuangan'],
            DokumenAcuanModel::MODUL_PENGADAAN_REGULASI => ['administrator', 'pengadaan'],
            default => [],
        };
    }

    public static function redirectTarget(string $modul, int $tahun = 0): string
    {
        if ($modul === DokumenAcuanModel::MODUL_MASTER_JRA) {
            return '?page=master_kategori&tab=jra';
        }
        if ($modul === DokumenAcuanModel::MODUL_MASTER_KLASIFIKASI) {
            return '?page=master_kategori&tab=klasifikasi';
        }
        if ($modul === DokumenAcuanModel::MODUL_MASTER_MAK) {
            return $tahun > 0 ? '?page=master_mak&tahun=' . $tahun : '?page=master_mak';
        }
        if ($modul === DokumenAcuanModel::MODUL_PENGADAAN_REGULASI) {
            return '?page=pengadaan_kelengkapan';
        }
        return '?page=master_sbu';
    }

    public function upload(): void
    {
        AuthHelper::requireRoles(['administrator', 'admin', 'keuangan', 'pengadaan']);
        CsrfHelper::requireValid();

        $modul = trim((string) ($_POST['modul'] ?? ''));
        $allowedRoles = self::allowedRolesForModul($modul);
        if ($allowedRoles === []) {
            Router::renderError(403, 'Modul Acuan Tidak Valid', 'Modul dokumen acuan tidak dikenali atau tidak diizinkan.');
            return;
        }

        AuthHelper::requireRoles($allowedRoles);

        $tahun = isset($_POST['tahun_anggaran']) && $_POST['tahun_anggaran'] !== ''
            ? (int) $_POST['tahun_anggaran']
            : SppdModel::currentYearWita();
        $safeYear = ($tahun >= 2000 && $tahun <= 2155) ? $tahun : SppdModel::currentYearWita();

        $judul = (string) ($_POST['judul'] ?? '');
        $nomor = isset($_POST['nomor_dokumen']) ? (string) $_POST['nomor_dokumen'] : null;

        try {
            if (!isset($_FILES['file_pdf']) || !is_array($_FILES['file_pdf'])) {
                throw new InvalidArgumentException('Pilih berkas PDF dokumen acuan untuk diunggah.');
            }
            (new DokumenAcuanModel(Database::pdo()))->saveFromUpload(
                $modul,
                $safeYear,
                $judul,
                $nomor,
                $_FILES['file_pdf'],
                AuthHelper::id()
            );
            $this->flash('success', 'Dokumen acuan PDF berhasil disimpan dan siap dipratinjau.', 'Acuan Tersimpan');
        } catch (InvalidArgumentException | RuntimeException $e) {
            $this->flash('error', $e->getMessage(), 'Unggah Gagal');
        } catch (Throwable $e) {
            error_log('DokumenAcuanController::upload error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menyimpan dokumen acuan PDF.', 'Unggah Gagal');
        }

        $this->redirect(AppUrlHelper::url(self::redirectTarget($modul, $safeYear)));
    }

    public function delete(): void
    {
        AuthHelper::requireRoles(['administrator', 'admin', 'keuangan', 'pengadaan']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_acuan']) ? (int) $_POST['id_acuan'] : 0;
        $model = new DokumenAcuanModel(Database::pdo());
        $existing = $id > 0 ? $model->find($id) : null;

        if ($existing !== null) {
            $modul = trim((string) ($existing['modul'] ?? ''));
            $allowedRoles = self::allowedRolesForModul($modul);
            if ($allowedRoles === []) {
                Router::renderError(403, 'Modul Acuan Tidak Valid', 'Modul dokumen acuan tidak dikenali atau tidak diizinkan.');
                return;
            }
            AuthHelper::requireRoles($allowedRoles);
            $yr = (int) ($existing['tahun_anggaran'] ?? SppdModel::currentYearWita());
            $target = self::redirectTarget($modul, $yr);
        } else {
            $redirModul = trim((string) ($_POST['modul_redirect'] ?? ''));
            $allowedRoles = $redirModul !== ''
                ? self::allowedRolesForModul($redirModul)
                : ['administrator', 'keuangan'];
            if ($allowedRoles === []) {
                Router::renderError(403, 'Modul Acuan Tidak Valid', 'Modul dokumen acuan tidak dikenali atau tidak diizinkan.');
                return;
            }
            AuthHelper::requireRoles($allowedRoles);
            $safeRedirModul = $redirModul !== '' ? $redirModul : DokumenAcuanModel::MODUL_MASTER_SBU;
            $target = self::redirectTarget($safeRedirModul);
        }

        if ($existing === null) {
            $this->flash('error', 'Dokumen acuan tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url($target));
        }

        try {
            $model->delete($id);
            $this->flash('success', 'Dokumen acuan PDF berhasil dihapus.', 'Terhapus');
        } catch (Throwable $e) {
            error_log('DokumenAcuanController::delete error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menghapus dokumen acuan PDF.', 'Gagal Menghapus');
        }

        $this->redirect(AppUrlHelper::url($target));
    }
}
