<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('PengadaanDokumentasiModel')) {
    require_once $sarsipRoot . '/models/PengadaanDokumentasiModel.php';
}
if (!class_exists('PengadaanKategoriService')) {
    require_once $sarsipRoot . '/services/PengadaanKategoriService.php';
}

final class PengadaanDokumentasiController extends Controller
{
    public function apiList(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan'], true);

        $idKontrak = isset($_GET['id_kontrak']) ? (int) $_GET['id_kontrak'] : 0;
        $kodeLaporan = strtoupper(trim((string) ($_GET['kode_laporan'] ?? 'LPP')));

        if ($idKontrak <= 0 || preg_match('/^LPP(_\d+)?$/', $kodeLaporan) !== 1) {
            $this->json(['ok' => false, 'message' => 'Parameter id_kontrak atau kode_laporan tidak valid.'], 400);
        }

        $pdo = Database::pdo();
        $kStmt = $pdo->prepare('SELECT * FROM pengadaan_kontrak WHERE id_kontrak = ? LIMIT 1');
        $kStmt->execute([$idKontrak]);
        $kontrak = $kStmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($kontrak)) {
            $this->json(['ok' => false, 'message' => 'Paket kontrak tidak ditemukan.'], 404);
        }
        if ($kontrak['deleted_at'] !== null && AuthHelper::role() !== 'administrator') {
            $this->json(['ok' => false, 'message' => 'Paket kontrak ini telah dibatalkan dan hanya dapat diakses oleh Administrator.'], 403);
        }
        if (!PengadaanKategoriService::kodeBerlaku($kontrak, $kodeLaporan)) {
            $this->json(['ok' => false, 'message' => "Dokumentasi {$kodeLaporan} tidak berlaku untuk kontrak ini."], 400);
        }

        $rows = (new PengadaanDokumentasiModel($pdo))->listByLaporan($idKontrak, $kodeLaporan);
        $groups = ['sebelum' => [], 'pelaksanaan' => [], 'sesudah' => []];
        foreach ($rows as $row) {
            $kat = (string) ($row['kategori'] ?? 'sebelum');
            if (!isset($groups[$kat])) {
                $groups[$kat] = [];
            }
            $groups[$kat][] = $row;
        }

        $this->json([
            'ok' => true,
            'id_kontrak' => $idKontrak,
            'kode_laporan' => $kodeLaporan,
            'count' => count($rows),
            'groups' => $groups,
            'items' => $rows,
        ]);
    }

    public function apiUpload(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan'], true);
        CsrfHelper::requireValid(true);

        $idKontrak = isset($_POST['id_kontrak']) ? (int) $_POST['id_kontrak'] : 0;
        $kodeLaporan = strtoupper(trim((string) ($_POST['kode_laporan'] ?? 'LPP')));
        $kategori = strtolower(trim((string) ($_POST['kategori'] ?? 'sebelum')));
        $keterangan = isset($_POST['keterangan']) ? (string) $_POST['keterangan'] : '';

        if (!isset($_FILES['foto']) || !is_array($_FILES['foto'])) {
            $this->json(['ok' => false, 'message' => 'Pilih berkas foto (JPG/PNG/WEBP) terlebih dahulu.'], 400);
        }
        $file = $_FILES['foto'];
        $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err !== UPLOAD_ERR_OK) {
            $this->json(['ok' => false, 'message' => 'Gagal mengunggah berkas foto (kode error: ' . $err . ').'], 400);
        }
        $tmpName = (string) ($file['tmp_name'] ?? '');
        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            $this->json(['ok' => false, 'message' => 'Sumber berkas unggahan foto tidak valid.'], 400);
        }

        try {
            $model = new PengadaanDokumentasiModel(Database::pdo());
            $saved = $model->storePhoto(
                $idKontrak,
                $kodeLaporan,
                $kategori,
                $tmpName,
                (string) ($file['name'] ?? ''),
                $keterangan,
                AuthHelper::id()
            );
            $count = $model->countByKontrak($idKontrak)[$kodeLaporan] ?? 0;

            $this->json([
                'ok' => true,
                'message' => 'Foto dokumentasi berhasil diunggah.',
                'item' => $saved,
                'count' => $count,
            ], 201);
        } catch (InvalidArgumentException | RuntimeException $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 400);
        } catch (Throwable $e) {
            error_log('PengadaanDokumentasiController::apiUpload error: ' . $e->getMessage());
            $this->json(['ok' => false, 'message' => 'Terjadi kesalahan saat menyimpan foto dokumentasi.'], 500);
        }
    }

    public function apiUpdateCaption(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan'], true);
        CsrfHelper::requireValid(true);

        $input = $this->readInput();
        $idFoto = isset($input['id_foto']) ? (int) $input['id_foto'] : 0;
        $keterangan = (string) ($input['keterangan'] ?? '');

        if ($idFoto <= 0) {
            $this->json(['ok' => false, 'message' => 'ID foto tidak valid.'], 400);
        }

        try {
            $ok = (new PengadaanDokumentasiModel(Database::pdo()))->updateCaption($idFoto, $keterangan);
            if (!$ok) {
                $this->json(['ok' => false, 'message' => 'Foto dokumentasi tidak ditemukan.'], 404);
            }
            $this->json(['ok' => true, 'message' => 'Keterangan foto berhasil disimpan.']);
        } catch (InvalidArgumentException | RuntimeException $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 400);
        } catch (Throwable $e) {
            error_log('PengadaanDokumentasiController::apiUpdateCaption error: ' . $e->getMessage());
            $this->json(['ok' => false, 'message' => 'Gagal memperbarui keterangan foto.'], 500);
        }
    }

    public function apiDelete(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan'], true);
        CsrfHelper::requireValid(true);

        $input = $this->readInput();
        $idFoto = isset($input['id_foto']) ? (int) $input['id_foto'] : 0;
        if ($idFoto <= 0) {
            $this->json(['ok' => false, 'message' => 'ID foto tidak valid.'], 400);
        }

        try {
            $model = new PengadaanDokumentasiModel(Database::pdo());
            $existing = $model->find($idFoto);
            if ($existing === null) {
                $this->json(['ok' => false, 'message' => 'Foto dokumentasi tidak ditemukan.'], 404);
            }
            $idKontrak = (int) ($existing['id_kontrak'] ?? 0);
            $kodeLaporan = strtoupper((string) ($existing['kode_laporan'] ?? 'LPP'));

            $model->deletePhoto($idFoto);
            $count = $model->countByKontrak($idKontrak)[$kodeLaporan] ?? 0;

            $this->json([
                'ok' => true,
                'message' => 'Foto dokumentasi berhasil dihapus.',
                'id_kontrak' => $idKontrak,
                'kode_laporan' => $kodeLaporan,
                'count' => $count,
            ]);
        } catch (InvalidArgumentException | RuntimeException $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 400);
        } catch (Throwable $e) {
            error_log('PengadaanDokumentasiController::apiDelete error: ' . $e->getMessage());
            $this->json(['ok' => false, 'message' => 'Gagal menghapus foto dokumentasi.'], 500);
        }
    }

    /**
     * Accept both application/json request bodies (window.apiFetch) and form-encoded POST.
     *
     * @return array<string, mixed>
     */
    private function readInput(): array
    {
        $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            if (is_string($raw) && trim($raw) !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        }
        return is_array($_POST) ? $_POST : [];
    }
}
