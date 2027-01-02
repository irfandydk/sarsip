<?php
declare(strict_types=1);

/**
 * Headless LibreOffice DOCX -> PDF converter with isolated Fontconfig loading
 * E-SAR's bundled offline fonts (`assets/fonts/URWBookman-*.otf`).
 *
 * Gracefully reports unavailability on servers without `soffice`/`libreoffice`
 * so callers can seamlessly fall back to the calibrated browser PDF exporter.
 */
final class LibreOfficePdfService
{
    private const TIMEOUT_SECONDS = 25;

    private static bool $binaryChecked = false;
    private static ?string $cachedBinary = null;

    public static function findBinary(): ?string
    {
        if (self::$binaryChecked) {
            return self::$cachedBinary;
        }
        self::$binaryChecked = true;

        $candidates = [];
        $envBin = getenv('ESAR_SOFFICE_BIN');
        if (is_string($envBin) && trim($envBin) !== '') {
            $candidates[] = trim($envBin);
        }
        $candidates = array_merge($candidates, [
            '/opt/homebrew/bin/soffice',
            '/usr/local/bin/soffice',
            '/usr/bin/soffice',
            '/usr/bin/libreoffice',
            '/Applications/LibreOffice.app/Contents/MacOS/soffice',
        ]);

        foreach ($candidates as $path) {
            if (is_file($path) && is_executable($path)) {
                self::$cachedBinary = $path;
                return $path;
            }
        }
        self::$cachedBinary = null;
        return null;
    }

    public static function isAvailable(): bool
    {
        return self::findBinary() !== null;
    }

    /**
     * Convert an existing `.docx` file into a vector PDF at `$targetPdfPath`.
     *
     * @throws RuntimeException When LibreOffice is unavailable, times out, or fails to produce a valid PDF.
     */
    public static function convertDocxToPdf(string $docxPath, string $targetPdfPath): void
    {
        $bin = self::findBinary();
        if ($bin === null) {
            throw new RuntimeException('LibreOffice tidak tersedia di server.');
        }
        if (!is_file($docxPath) || filesize($docxPath) === 0) {
            throw new RuntimeException('Berkas sumber DOCX tidak ditemukan atau kosong.');
        }

        $workDir = rtrim(sys_get_temp_dir(), '/\\') . '/esar_lo_' . bin2hex(random_bytes(8));
        $profileDir = $workDir . '/profile';
        $homeDir = $workDir . '/home';
        $xdgConfig = $homeDir . '/.config';
        $xdgCache = $homeDir . '/.cache';
        $xdgData = $homeDir . '/.local/share';
        $outDir = $workDir . '/out';
        $fontCacheDir = $workDir . '/fc_cache';

        foreach ([$workDir, $profileDir, $homeDir, $xdgConfig, $xdgCache, $xdgData, $outDir, $fontCacheDir] as $dir) {
            if (!@mkdir($dir, 0700, true) && !is_dir($dir)) {
                self::rmDirRecursive($workDir);
                throw new RuntimeException('Gagal menyiapkan direktori sementara konversi PDF.');
            }
        }

        try {
            $sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2);
            $assetsFontsDir = $sarsipRoot . '/assets/fonts';

            $fcFile = $workDir . '/fonts.conf';
            $fcXml = self::buildFontconfigXml($assetsFontsDir, $fontCacheDir);
            file_put_contents($fcFile, $fcXml);

            $env = self::buildCleanEnv($homeDir, $fcFile);
            $cmd = [
                $bin,
                '--headless',
                '--nologo',
                '--nofirststartwizard',
                '--norestore',
                '--nolockcheck',
                '-env:UserInstallation=file://' . $profileDir,
                '--convert-to',
                'pdf',
                '--outdir',
                $outDir,
                $docxPath,
            ];

            $descriptors = [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ];
            $proc = @proc_open($cmd, $descriptors, $pipes, $outDir, $env);
            if (!is_resource($proc)) {
                throw new RuntimeException('Gagal menjalankan proses LibreOffice.');
            }
            fclose($pipes[0]);
            stream_set_blocking($pipes[1], false);
            stream_set_blocking($pipes[2], false);

            $stdout = '';
            $stderr = '';
            $deadline = microtime(true) + self::TIMEOUT_SECONDS;
            $exitCode = -1;

            while (true) {
                $stdout .= (string) stream_get_contents($pipes[1]);
                $stderr .= (string) stream_get_contents($pipes[2]);
                $status = proc_get_status($proc);
                if (!$status['running']) {
                    $exitCode = (int) $status['exitcode'];
                    break;
                }
                if (microtime(true) >= $deadline) {
                    @proc_terminate($proc, 9);
                    fclose($pipes[1]);
                    fclose($pipes[2]);
                    proc_close($proc);
                    throw new RuntimeException('Konversi PDF via LibreOffice melebihi batas waktu.');
                }
                usleep(50000);
            }
            $stdout .= (string) stream_get_contents($pipes[1]);
            $stderr .= (string) stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($proc);

            $expectedBase = pathinfo($docxPath, PATHINFO_FILENAME) . '.pdf';
            $produced = $outDir . '/' . $expectedBase;
            if (!is_file($produced)) {
                $found = glob($outDir . '/*.pdf') ?: [];
                $produced = $found[0] ?? '';
            }
            if ($produced === '' || !is_file($produced) || filesize($produced) < 64) {
                $errMsg = trim($stderr !== '' ? $stderr : $stdout);
                throw new RuntimeException('LibreOffice gagal membuat berkas PDF (exit ' . $exitCode . ')' . ($errMsg !== '' ? ': ' . mb_substr($errMsg, 0, 240, 'UTF-8') : '.'));
            }

            $fh = @fopen($produced, 'rb');
            $magic = $fh ? (string) fread($fh, 5) : '';
            if ($fh) {
                fclose($fh);
            }
            if ($magic !== '%PDF-') {
                throw new RuntimeException('Berkas keluaran LibreOffice bukan PDF yang valid.');
            }

            $targetDir = dirname($targetPdfPath);
            if (!is_dir($targetDir)) {
                @mkdir($targetDir, 0700, true);
            }
            if (!@rename($produced, $targetPdfPath)) {
                if (!@copy($produced, $targetPdfPath)) {
                    throw new RuntimeException('Gagal memindahkan berkas PDF hasil konversi.');
                }
            }
        } finally {
            self::rmDirRecursive($workDir);
        }
    }

    private static function buildFontconfigXml(string $assetsFontsDir, string $cacheDir): string
    {
        $esc = static fn (string $s): string => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $lines = [
            '<?xml version="1.0"?>',
            '<!DOCTYPE fontconfig SYSTEM "fonts.dtd">',
            '<fontconfig>',
        ];
        foreach (['/etc/fonts/fonts.conf', '/opt/homebrew/etc/fonts/fonts.conf', '/usr/local/etc/fonts/fonts.conf'] as $sysConf) {
            if (is_file($sysConf)) {
                $lines[] = '  <include ignore_missing="yes">' . $esc($sysConf) . '</include>';
                break;
            }
        }
        if (is_dir($assetsFontsDir)) {
            $lines[] = '  <dir>' . $esc($assetsFontsDir) . '</dir>';
            // Map Bookman Old Style -> URW Bookman when native MS font is absent
            $lines[] = '  <alias binding="same"><family>Bookman Old Style</family><prefer><family>URW Bookman</family></prefer></alias>';
        }
        $lines[] = '  <alias binding="same"><family>Arial</family><prefer><family>Liberation Sans</family></prefer></alias>';
        $lines[] = '  <alias binding="same"><family>Times New Roman</family><prefer><family>Liberation Serif</family></prefer></alias>';
        $lines[] = '  <cachedir>' . $esc($cacheDir) . '</cachedir>';
        $lines[] = '</fontconfig>';
        return implode("\n", $lines) . "\n";
    }

    /**
     * @return array<string, string>
     */
    private static function buildCleanEnv(string $homeDir, string $fcFile): array
    {
        $env = [];
        foreach (['PATH', 'LANG', 'LC_ALL', 'TMPDIR', 'SYSTEMROOT'] as $k) {
            $v = getenv($k);
            if (is_string($v) && $v !== '') {
                $env[$k] = $v;
            }
        }
        if (!isset($env['PATH'])) {
            $env['PATH'] = '/opt/homebrew/bin:/usr/local/bin:/usr/bin:/bin';
        }
        $env['HOME'] = $homeDir;
        $env['XDG_CONFIG_HOME'] = $homeDir . '/.config';
        $env['XDG_CACHE_HOME'] = $homeDir . '/.cache';
        $env['XDG_DATA_HOME'] = $homeDir . '/.local/share';
        $env['FONTCONFIG_FILE'] = $fcFile;
        $env['SAL_USE_VCLPLUGIN'] = 'svp';
        return $env;
    }

    private static function rmDirRecursive(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $item) {
            $p = $item->getPathname();
            if ($item->isDir() && !$item->isLink()) {
                @rmdir($p);
            } else {
                @unlink($p);
            }
        }
        @rmdir($dir);
    }
}
