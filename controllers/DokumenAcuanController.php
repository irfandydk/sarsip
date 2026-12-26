<?php
declare(strict_types=1);

final class DokumenAcuanController extends Controller
{
    public function upload(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);
        CsrfHelper::requireValid();

        $modulRaw = trim((string) ($_POST['modul'] ?? ''));
        $modul = in_array($modulRaw, DokumenAcuanModel::MODUL_LIST, true)
            ? $modulRaw
            : DokumenAcuanModel::MODUL_MASTER_SBU;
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

        $target = ($modul === DokumenAcuanModel::MODUL_MASTER_MAK)
            ? '?page=master_mak&tahun=' . $safeYear
            : '?page=master_sbu';
        $this->redirect(AppUrlHelper::url($target));
    }

    public function delete(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_acuan']) ? (int) $_POST['id_acuan'] : 0;
        $model = new DokumenAcuanModel(Database::pdo());
        $existing = $id > 0 ? $model->find($id) : null;

        $target = '?page=master_sbu';
        if ($existing !== null) {
            $modul = (string) ($existing['modul'] ?? '');
            $yr = (int) ($existing['tahun_anggaran'] ?? SppdModel::currentYearWita());
            $target = ($modul === DokumenAcuanModel::MODUL_MASTER_MAK)
                ? '?page=master_mak&tahun=' . $yr
                : '?page=master_sbu';
        } elseif (($_POST['modul_redirect'] ?? '') === DokumenAcuanModel::MODUL_MASTER_MAK) {
            $target = '?page=master_mak';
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
