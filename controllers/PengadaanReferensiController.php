<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
foreach ([
    '/models/AppSettingModel.php',
    '/services/PengadaanKategoriService.php',
    '/services/PengadaanPanduanService.php',
] as $rel) {
    require_once $sarsipRoot . $rel;
}

final class PengadaanReferensiController extends Controller
{
    public function kelengkapan(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();

        $rawKat = strtolower(trim((string) ($_GET['kategori'] ?? 'barang')));
        $kategoriAktif = array_key_exists($rawKat, PengadaanKategoriService::KATEGORI) ? $rawKat : 'barang';

        $baris = PengadaanPanduanService::baris($kategoriAktif, $pdo);
        $perFase = [];
        foreach ($baris as $row) {
            $perFase[(string) $row['fase']][] = $row;
        }

        $this->render('pengadaan/kelengkapan', [
            'pageTitle' => 'Kelengkapan Dokumen Pengadaan — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Kelengkapan Dokumen',
            'breadcrumb' => 'Pengadaan Barang & Jasa / Kelengkapan Dokumen',
            'settings' => $settings,
            'kategoriAktif' => $kategoriAktif,
            'definisi' => PengadaanPanduanService::definisi($kategoriAktif),
            'batasSpk' => PengadaanKategoriService::BATAS_SPK[$kategoriAktif],
            'barisDokumen' => $baris,
            'perFase' => $perFase,
            'perMetode' => PengadaanPanduanService::perMetode($kategoriAktif),
            'target' => PengadaanPanduanService::target($kategoriAktif, 2),
        ], 'app');
    }
}
