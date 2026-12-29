<?php
declare(strict_types=1);

final class DokumenAcuanController extends Controller
{
    /**
     * @return string[]
     */
    public static function allowedRolesForModul(string $modul): array
    {
        if ($modul === DokumenAcuanModel::MODUL_MASTER_JRA) {
            return ['administrator', 'admin'];
        }
        return ['administrator', 'keuangan'];
    }

    public static function redirectTarget(string $modul, int $tahun = 0): string
    {
        if ($modul === DokumenAcuanModel::MODUL_MASTER_JRA) {
            return '?page=master_kategori&tab=jra';
        }
        if ($modul === DokumenAcuanModel::MODUL_MASTER_MAK) {
            return $tahun > 0 ? '?page=master_mak&tahun=' . $tahun : '?page=master_mak';
        }
        return '?page=master_sbu';
    }

    public function upload(): void
    {
        AuthHelper::requireRoles(['administrator', 'admin', 'keuangan']);
        CsrfHelper::requireValid();

        $modulRaw = trim((string) ($_POST['modul'] ?? ''));
        $modul = in_array($modulRaw, DokumenAcuanModel::MODUL_LIST, true)
            ? $modulRaw
            : DokumenAcuanModel::MODUL_MASTER_SBU;

        AuthHelper::requireRoles(self::allowedRolesForModul($modul));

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
        AuthHelper::requireRoles(['administrator', 'admin', 'keuangan']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_acuan']) ? (int) $_POST['id_acuan'] : 0;
        $model = new DokumenAcuanModel(Database::pdo());
        $existing = $id > 0 ? $model->find($id) : null;

        if ($existing !== null) {
            $modul = (string) ($existing['modul'] ?? '');
            AuthHelper::requireRoles(self::allowedRolesForModul($modul));
            $yr = (int) ($existing['tahun_anggaran'] ?? SppdModel::currentYearWita());
            $target = self::redirectTarget($modul, $yr);
        } else {
            $redirModul = trim((string) ($_POST['modul_redirect'] ?? ''));
            $safeRedirModul = in_array($redirModul, DokumenAcuanModel::MODUL_LIST, true)
                ? $redirModul
                : DokumenAcuanModel::MODUL_MASTER_SBU;
            AuthHelper::requireRoles(self::allowedRolesForModul($safeRedirModul));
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
