<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('DocumentCanvasService')) {
    require_once $sarsipRoot . '/services/DocumentCanvasService.php';
}
if (!class_exists('WordExportService')) {
    require_once $sarsipRoot . '/services/WordExportService.php';
}
if (!class_exists('PengadaanKategoriService')) {
    require_once $sarsipRoot . '/services/PengadaanKategoriService.php';
}
if (!class_exists('PengadaanPenomoranService')) {
    require_once $sarsipRoot . '/services/PengadaanPenomoranService.php';
}
if (!class_exists('SecurityHelper')) {
    require_once $sarsipRoot . '/helpers/SecurityHelper.php';
}
if (!class_exists('UploadHelper')) {
    require_once $sarsipRoot . '/helpers/UploadHelper.php';
}

/**
 * Ekspor massal ZIP dokumen pengadaan:
 * - mode 'docx': render on-the-fly via DocumentCanvasService + WordExportService (suntingan & gaya Canvas ikut terbawa).
 * - mode 'arsip': kemas PDF sah bertanda tangan dari uploads/pengadaan_arsip/.
 */
final class PengadaanZipService
{
    /**
     * @param list<string> $kodeList Kosong = seluruh dokumen berlaku (docx) atau seluruh PDF sah (arsip).
     * @return array{path: string, filename: string, count: int, files: list<string>, skipped: list<string>}
     */
    public static function createZip(int $idKontrak, array $kodeList, string $mode, PDO $pdo, bool $allowDeleted = false): array
    {
        if ($idKontrak <= 0) {
            throw new InvalidArgumentException('ID kontrak tidak valid.');
        }

        $cleanMode = strtolower(trim($mode));
        if (!in_array($cleanMode, ['docx', 'arsip'], true)) {
            throw new InvalidArgumentException('Mode ekspor ZIP harus "docx" atau "arsip".');
        }

        if (!class_exists('ZipArchive')) {
            throw new RuntimeException('Ekstensi ZipArchive tidak tersedia di server.');
        }

        $kStmt = $pdo->prepare('SELECT * FROM pengadaan_kontrak WHERE id_kontrak = ? LIMIT 1');
        $kStmt->execute([$idKontrak]);
        $kontrak = $kStmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($kontrak)) {
            throw new RuntimeException('Paket kontrak tidak ditemukan.', 404);
        }
        if (!$allowDeleted && $kontrak['deleted_at'] !== null) {
            throw new RuntimeException('Paket kontrak ini telah dibatalkan dan tidak dapat diekspor.', 403);
        }

        $requested = [];
        foreach ($kodeList as $kd) {
            $clean = strtoupper(trim((string) $kd));
            if ($clean !== '') {
                $requested[] = $clean;
            }
        }
        $requested = array_values(array_unique($requested));

        $slug = self::contractSlug($kontrak, $idKontrak);
        $suffix = $cleanMode === 'arsip' ? 'ARSIP_PDF' : 'DOCX';
        $zipFilename = SecurityHelper::sanitizeFilename("PENGADAAN_{$slug}_{$suffix}.zip");
        if (!str_ends_with(strtolower($zipFilename), '.zip')) {
            $zipFilename .= '.zip';
        }

        $tmpBase = tempnam(sys_get_temp_dir(), 'esar_pzip_');
        if ($tmpBase === false) {
            throw new RuntimeException('Tidak dapat membuat berkas sementara ZIP.');
        }
        $zipPath = $tmpBase . '.zip';
        @unlink($tmpBase);

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuka arsip ZIP untuk ditulis.');
        }

        $tempFiles = [];
        $addedFiles = [];
        $skipped = [];

        try {
            if ($cleanMode === 'docx') {
                $targets = self::resolveDocxTargets($kontrak, $requested);
                $seq = 1;
                foreach ($targets as $kode) {
                    $info = PengadaanPenomoranService::resolveDocInfo($kode);
                    $baseKode = strtolower((string) $info['base_kode']);
                    $subId = $info['is_termin'] ? (int) $info['termin_ke'] : 0;
                    $docType = 'pengadaan_' . $baseKode;
                    if (!in_array($docType, DocumentCanvasService::KNOWN_DOC_TYPES, true)) {
                        $skipped[] = $kode;
                        continue;
                    }

                    $doc = DocumentCanvasService::resolve($docType, $idKontrak, $subId, $pdo);
                    $tmpDocxBase = tempnam(sys_get_temp_dir(), 'esar_zdocx_');
                    if ($tmpDocxBase === false) {
                        throw new RuntimeException("Gagal menyiapkan file sementara untuk {$kode}.");
                    }
                    $tmpDocx = $tmpDocxBase . '.docx';
                    @unlink($tmpDocxBase);
                    $tempFiles[] = $tmpDocx;

                    WordExportService::exportDocx($doc, $tmpDocx);

                    $entryName = sprintf('%02d_%s.docx', $seq, preg_replace('/[^A-Z0-9_]/', '_', $kode) ?? $kode);
                    $zip->addFile($tmpDocx, $entryName);
                    $addedFiles[] = $entryName;
                    $seq++;
                }
            } else {
                $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
                $arsipDir = $root . '/uploads/pengadaan_arsip';
                $realBase = is_dir($arsipDir) ? realpath($arsipDir) : false;

                $dStmt = $pdo->prepare(
                    "SELECT kode_dokumen, file_pdf FROM pengadaan_dokumen WHERE id_kontrak = ? AND file_pdf IS NOT NULL AND TRIM(file_pdf) <> ''"
                );
                $dStmt->execute([$idKontrak]);
                $rows = $dStmt->fetchAll(PDO::FETCH_ASSOC);

                usort(
                    $rows,
                    static fn (array $a, array $b): int => (PengadaanPenomoranService::resolveDocInfo((string) $a['kode_dokumen'])['urutan'] ?? 99)
                        <=> (PengadaanPenomoranService::resolveDocInfo((string) $b['kode_dokumen'])['urutan'] ?? 99)
                );

                $seq = 1;
                foreach ($rows as $row) {
                    $kode = strtoupper(trim((string) ($row['kode_dokumen'] ?? '')));
                    if ($requested !== [] && !in_array($kode, $requested, true)) {
                        continue;
                    }

                    $rawFile = (string) ($row['file_pdf'] ?? '');
                    $safeBase = basename(str_replace('\\', '/', $rawFile));
                    if ($safeBase === '' || $safeBase === '.' || $safeBase === '..' || $realBase === false) {
                        $skipped[] = $kode;
                        continue;
                    }

                    $absPath = realpath($arsipDir . '/' . $safeBase);
                    if (
                        $absPath === false
                        || !is_file($absPath)
                        || !str_starts_with($absPath, rtrim($realBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)
                    ) {
                        $skipped[] = $kode;
                        continue;
                    }

                    // K4-M15: jangan bungkus berkas yang jelas rusak / bukan PDF ke dalam ZIP.
                    $fh = @fopen($absPath, 'rb');
                    $head = $fh ? (string) fread($fh, 5) : '';
                    $size = @filesize($absPath);
                    $tail = '';
                    if ($fh && $size !== false && $size > 0) {
                        fseek($fh, max(0, $size - 1024));
                        $tail = (string) fread($fh, 1024);
                    }
                    if ($fh) {
                        fclose($fh);
                    }
                    if ($head !== '%PDF-' || $size === false || $size < 20 || !str_contains($tail, '%%EOF')) {
                        $skipped[] = $kode;
                        continue;
                    }

                    $entryName = sprintf('%02d_%s.pdf', $seq, preg_replace('/[^A-Z0-9_]/', '_', $kode) ?? $kode);
                    $zip->addFile($absPath, $entryName);
                    $addedFiles[] = $entryName;
                    $seq++;
                }
            }

            $zip->close();
        } catch (Throwable $e) {
            $zip->close();
            if (is_file($zipPath)) {
                @unlink($zipPath);
            }
            foreach ($tempFiles as $tf) {
                if (is_file($tf)) {
                    @unlink($tf);
                }
            }
            throw $e;
        }

        // Safe to delete temp .docx files now that $zip->close() flushed them into $zipPath
        foreach ($tempFiles as $tf) {
            if (is_file($tf)) {
                @unlink($tf);
            }
        }

        if ($addedFiles === []) {
            if (is_file($zipPath)) {
                @unlink($zipPath);
            }
            return [
                'path' => '',
                'filename' => $zipFilename,
                'count' => 0,
                'files' => [],
                'skipped' => $skipped,
            ];
        }

        return [
            'path' => $zipPath,
            'filename' => $zipFilename,
            'count' => count($addedFiles),
            'files' => $addedFiles,
            'skipped' => $skipped,
        ];
    }

    /**
     * @param array<string, mixed> $kontrak
     * @param list<string> $requested
     * @return list<string>
     */
    private static function resolveDocxTargets(array $kontrak, array $requested): array
    {
        if ($requested !== []) {
            $targets = $requested;
        } else {
            if (($kontrak['cara_pembayaran'] ?? 'sekaligus') === 'termin') {
                $targets = PengadaanKategoriService::dokumenUtamaTermin($kontrak);
                $jml = max(1, (int) ($kontrak['jumlah_termin'] ?? 1));
                for ($t = 1; $t <= $jml; $t++) {
                    array_push($targets, "BAPP_{$t}", "BAST_{$t}", "BAP_{$t}");
                    if (PengadaanKategoriService::adaLaporan($kontrak)) {
                        $targets[] = "LPP_{$t}";
                    }
                }
            } else {
                $targets = PengadaanKategoriService::dokumenSekaligus($kontrak);
                if (PengadaanKategoriService::adaLaporan($kontrak)) {
                    $targets[] = 'LPP';
                }
            }
        }

        usort(
            $targets,
            static fn (string $a, string $b): int => (PengadaanPenomoranService::resolveDocInfo($a)['urutan'] ?? 99)
                <=> (PengadaanPenomoranService::resolveDocInfo($b)['urutan'] ?? 99)
        );

        return $targets;
    }

    /**
     * @param array<string, mixed> $kontrak
     */
    private static function contractSlug(array $kontrak, int $idKontrak): string
    {
        $raw = trim((string) ($kontrak['nomor_kontrak'] ?? ''));
        if ($raw === '') {
            $raw = 'KONTRAK_' . $idKontrak;
        }
        $slug = preg_replace('/[^A-Za-z0-9]+/', '_', $raw) ?? ('KONTRAK_' . $idKontrak);
        return trim($slug, '_') ?: ('KONTRAK_' . $idKontrak);
    }
}
