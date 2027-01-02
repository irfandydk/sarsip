<?php
declare(strict_types=1);

final class BackupService
{
    private const ALLOWED_SQL_MIMES = [
        'text/plain',
        'text/x-sql',
        'application/sql',
        'application/x-sql',
        'text/sql',
        'application/octet-stream',
    ];

    private PDO $db;
    private string $uploadsDir;

    public function __construct(?PDO $pdo = null, ?string $uploadsDir = null)
    {
        $this->db = $pdo ?? Database::pdo();
        $this->uploadsDir = $uploadsDir ?? (defined('UPLOADS_DIR') ? UPLOADS_DIR : dirname(__DIR__) . '/uploads');
    }

    /**
     * Stream a view-safe SQL dump directly to a file (constant memory usage):
     *   - BASE TABLE: DROP TABLE IF EXISTS + CREATE TABLE + INSERT INTO (explicit columns, PDO::quote)
     *   - VIEW:       CREATE OR REPLACE VIEW (never DROP TABLE or INSERT INTO view_*)
     */
    public function generateSqlDumpToFile(?string $targetPath = null): string
    {
        if ($targetPath === null || trim($targetPath) === '') {
            $tmpBase = tempnam(sys_get_temp_dir(), 'esar_sql_');
            if ($tmpBase === false) {
                throw new RuntimeException('Gagal membuat berkas sementara untuk backup SQL.');
            }
            $path = $tmpBase . '.sql';
            @unlink($tmpBase);
        } else {
            $path = $targetPath;
        }

        $fh = @fopen($path, 'wb');
        if ($fh === false) {
            throw new RuntimeException('Gagal membuka berkas backup SQL untuk penulisan.');
        }
        @chmod($path, 0600);

        $write = static function (string $chunk) use ($fh): void {
            if (fwrite($fh, $chunk) === false) {
                throw new RuntimeException('Gagal menulis data ke berkas backup SQL.');
            }
        };

        try {
            $baseTables = [];
            $views = [];

            $stmt = $this->db->query('SHOW FULL TABLES');
            while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
                $name = (string) ($row[0] ?? '');
                $type = strtoupper(trim((string) ($row[1] ?? 'BASE TABLE')));
                if ($name === '') {
                    continue;
                }
                if ($type === 'VIEW') {
                    $views[] = $name;
                } else {
                    $baseTables[] = $name;
                }
            }

            $write("-- E-SAR (sarsip) SQL Backup\n");
            $write('-- Generated: ' . date('Y-m-d H:i:s T') . "\n");
            $write("SET FOREIGN_KEY_CHECKS=0;\n");
            $write("SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n");
            $write("SET time_zone = \"+08:00\";\n\n");

            // 1. Real BASE TABLES (structure + data)
            foreach ($baseTables as $table) {
                $qTable = self::quoteIdentifier($table);
                $write("-- --------------------------------------------------------\n");
                $write("-- Table structure for table {$qTable}\n");
                $write("-- --------------------------------------------------------\n");
                $write("DROP TABLE IF EXISTS {$qTable};\n");

                $createRow = $this->db->query("SHOW CREATE TABLE {$qTable}")->fetch(PDO::FETCH_NUM);
                $createSql = is_array($createRow) ? (string) ($createRow[1] ?? '') : '';
                if ($createSql !== '') {
                    $write($createSql . ";\n");
                }
                $write("\n");

                $dataStmt = $this->db->query("SELECT * FROM {$qTable}");
                $colCount = $dataStmt->columnCount();
                $colNames = [];
                for ($i = 0; $i < $colCount; $i++) {
                    $meta = $dataStmt->getColumnMeta($i);
                    $colNames[] = self::quoteIdentifier((string) ($meta['name'] ?? ('col_' . $i)));
                }
                $colsSql = implode(', ', $colNames);

                $rowCount = 0;
                while ($row = $dataStmt->fetch(PDO::FETCH_NUM)) {
                    $values = [];
                    foreach ($row as $val) {
                        if ($val === null) {
                            $values[] = 'NULL';
                        } elseif (is_int($val) || is_float($val)) {
                            $values[] = (string) $val;
                        } else {
                            $values[] = $this->db->quote((string) $val);
                        }
                    }
                    $write("INSERT INTO {$qTable} ({$colsSql}) VALUES (" . implode(', ', $values) . ");\n");
                    $rowCount++;
                }

                if ($rowCount > 0) {
                    $write("\n");
                }
            }

            // 2. SQL VIEWS (definition only — NEVER INSERT INTO)
            if ($views !== []) {
                $write("-- --------------------------------------------------------\n");
                $write("-- SQL Views (structure only)\n");
                $write("-- --------------------------------------------------------\n\n");

                foreach ($views as $view) {
                    $qView = self::quoteIdentifier($view);
                    $viewRow = $this->db->query("SHOW CREATE VIEW {$qView}")->fetch(PDO::FETCH_NUM);
                    $rawViewSql = is_array($viewRow) ? (string) ($viewRow[1] ?? '') : '';
                    if ($rawViewSql === '') {
                        continue;
                    }
                    $portableSql = self::normalizeCreateViewSql($rawViewSql, $view);
                    $write($portableSql . ";\n\n");
                }
            }

            $write("SET FOREIGN_KEY_CHECKS=1;\n");
            fclose($fh);
            return $path;
        } catch (Throwable $e) {
            if (is_resource($fh)) {
                fclose($fh);
            }
            if (is_file($path)) {
                @unlink($path);
            }
            throw $e;
        }
    }

    /**
     * Generate a view-safe SQL dump string (delegates to streaming temp file).
     */
    public function generateSqlDump(): string
    {
        $path = $this->generateSqlDumpToFile();
        try {
            $sql = file_get_contents($path);
            if ($sql === false) {
                throw new RuntimeException('Gagal membaca hasil dump SQL sementara.');
            }
            return $sql;
        } finally {
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    /**
     * Bundle all files under uploads/ into a temporary ZIP archive and return its path.
     * Caller is responsible for streaming and unlinking the returned file.
     */
    public function createUploadsZip(): string
    {
        if (!extension_loaded('zip')) {
            throw new RuntimeException('Ekstensi PHP ZipArchive tidak aktif pada server.');
        }

        $realBase = realpath($this->uploadsDir);
        if ($realBase === false || !is_dir($realBase)) {
            throw new RuntimeException('Direktori uploads tidak ditemukan.');
        }

        $tmpBase = tempnam(sys_get_temp_dir(), 'esar_uploads_');
        if ($tmpBase === false) {
            throw new RuntimeException('Gagal membuat berkas sementara untuk arsip ZIP.');
        }
        $zipPath = $tmpBase . '.zip';
        @unlink($tmpBase);

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($zipPath);
            throw new RuntimeException('Gagal membuka arsip ZIP untuk penulisan.');
        }

        $isOpen = true;
        $added = 0;
        try {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($realBase, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::LEAVES_ONLY
            );

            $basePrefix = rtrim($realBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
            foreach ($iterator as $fileInfo) {
                if (!$fileInfo instanceof SplFileInfo || !$fileInfo->isFile()) {
                    continue;
                }
                $fileName = $fileInfo->getFilename();
                if ($fileName === '.DS_Store') {
                    continue;
                }
                $realFile = $fileInfo->getRealPath();
                if ($realFile === false || !str_starts_with($realFile, $basePrefix)) {
                    continue;
                }
                $relPath = str_replace('\\', '/', substr($realFile, strlen($basePrefix)));
                if (str_starts_with($relPath, 'tmp_restore/') || str_starts_with($relPath, 'asset_tmp/')) {
                    continue;
                }
                if ($zip->addFile($realFile, 'uploads/' . $relPath)) {
                    $added++;
                }
            }

            $closed = $zip->close();
            $isOpen = false;
            if ($closed !== true) {
                throw new RuntimeException('Gagal menutup dan memfinalisasi arsip ZIP.');
            }
            if ($added === 0 || !is_file($zipPath)) {
                throw new RuntimeException('Tidak ada berkas yang dapat diarsipkan di folder uploads.');
            }
            @chmod($zipPath, 0600);
        } catch (Throwable $e) {
            if ($isOpen) {
                @$zip->close();
            }
            if (is_file($zipPath)) {
                @unlink($zipPath);
            }
            throw $e;
        }

        return $zipPath;
    }

    /**
     * Validate and restore a `.sql` dump file safely statement-by-statement.
     *
     * @return array{ok: bool, statements: int, message: string}
     */
    public function restoreSql(string $filePath): array
    {
        if ($filePath === '' || !is_file($filePath) || !is_readable($filePath)) {
            return ['ok' => false, 'statements' => 0, 'message' => 'File SQL tidak ditemukan atau tidak dapat dibaca.'];
        }

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        if ($ext !== 'sql') {
            return ['ok' => false, 'statements' => 0, 'message' => 'Ekstensi file tidak valid. Hanya file .sql yang diizinkan.'];
        }

        $size = filesize($filePath);
        if ($size === false || $size <= 0) {
            return ['ok' => false, 'statements' => 0, 'message' => 'File SQL kosong atau rusak.'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = strtolower((string) ($finfo->file($filePath) ?: ''));
        if ($mime === '' || !in_array($mime, self::ALLOWED_SQL_MIMES, true)) {
            return ['ok' => false, 'statements' => 0, 'message' => "Tipe MIME file tidak diizinkan untuk restore SQL ({$mime})."];
        }

        $sql = file_get_contents($filePath);
        if ($sql === false || trim($sql) === '') {
            return ['ok' => false, 'statements' => 0, 'message' => 'Isi file SQL tidak dapat dibaca atau kosong.'];
        }

        if (str_contains($sql, "\0") || !self::looksLikeTextSql($sql)) {
            return ['ok' => false, 'statements' => 0, 'message' => 'Konten file tidak menyerupai berkas SQL teks yang valid.'];
        }

        $statements = self::splitSqlStatements($sql);
        if ($statements === []) {
            return ['ok' => false, 'statements' => 0, 'message' => 'Tidak ditemukan perintah SQL yang dapat dijalankan.'];
        }

        // Pre-scan all statements outside literals/comments before executing anything
        foreach ($statements as $idx => $statement) {
            $dangerous = self::findDangerousSqlPrimitive($statement);
            if ($dangerous !== null) {
                return [
                    'ok' => false,
                    'statements' => 0,
                    'message' => 'Restore SQL ditolak demi keamanan: ditemukan primitif terlarang ' . $dangerous . ' pada perintah ke-' . ($idx + 1) . '.',
                ];
            }
        }

        $prevSqlMode = null;
        $prevTimeZone = null;
        try {
            $sessionRow = $this->db->query('SELECT @@SESSION.sql_mode, @@SESSION.time_zone')->fetch(PDO::FETCH_NUM);
            if (is_array($sessionRow)) {
                $prevSqlMode = isset($sessionRow[0]) ? (string) $sessionRow[0] : null;
                $prevTimeZone = isset($sessionRow[1]) ? (string) $sessionRow[1] : null;
            }
        } catch (Throwable) {
            // Keep fallbacks if session variables cannot be inspected.
        }

        // Pre-restore emergency snapshot so mid-restore DDL failure leaves a recovery file on disk
        $snapshotPath = null;
        try {
            $candidate = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
                . DIRECTORY_SEPARATOR
                . 'esar_pre_restore_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.sql';
            $snapshotPath = $this->generateSqlDumpToFile($candidate);
        } catch (Throwable) {
            $snapshotPath = null;
        }

        $executed = 0;
        $this->db->exec('SET FOREIGN_KEY_CHECKS=0');
        try {
            foreach ($statements as $statement) {
                $this->db->exec($statement);
                $executed++;
            }
        } catch (Throwable $e) {
            $keptSnapshot = null;
            if ($executed > 0 && $snapshotPath !== null && is_file($snapshotPath)) {
                $keptSnapshot = $snapshotPath;
            } elseif ($snapshotPath !== null && is_file($snapshotPath)) {
                @unlink($snapshotPath);
            }
            $partialNote = $executed > 0
                ? ' Perhatian: ' . $executed . ' perintah sebelumnya mungkin sudah dijalankan sebagian (DDL MySQL bersifat auto-commit); periksa konsistensi database atau ulangi restore dari cadangan yang valid.'
                : '';
            if ($keptSnapshot !== null) {
                $partialNote .= ' Snapshot darurat sebelum restore disimpan sebagai berkas: ' . basename($keptSnapshot) . '.';
            }
            $res = [
                'ok' => false,
                'statements' => $executed,
                'message' => 'Restore SQL gagal pada perintah ke-' . ($executed + 1) . ': ' . $e->getMessage() . $partialNote,
            ];
            if ($keptSnapshot !== null) {
                $res['snapshot_path'] = $keptSnapshot;
            }
            return $res;
        } finally {
            try {
                $this->db->exec('SET FOREIGN_KEY_CHECKS=1');
            } catch (Throwable) {
                // Ignore cleanup failure if connection dropped.
            }
            try {
                if ($prevSqlMode !== null) {
                    $this->db->exec('SET SESSION sql_mode = ' . $this->db->quote($prevSqlMode));
                }
            } catch (Throwable) {
                // Ignore cleanup failure if connection dropped.
            }
            try {
                $tzToRestore = ($prevTimeZone !== null && $prevTimeZone !== '') ? $prevTimeZone : '+08:00';
                $this->db->exec('SET SESSION time_zone = ' . $this->db->quote($tzToRestore));
            } catch (Throwable) {
                // Ignore cleanup failure if connection dropped.
            }
        }

        if ($snapshotPath !== null && is_file($snapshotPath)) {
            @unlink($snapshotPath);
        }

        return [
            'ok' => true,
            'statements' => $executed,
            'message' => "Restore database berhasil ({$executed} perintah SQL dijalankan).",
        ];
    }

    /**
     * Collect lightweight overview info for the backup_restore UI.
     *
     * @return array{base_tables: int, views: int, upload_files: int, upload_bytes: int}
     */
    public function getBackupStats(): array
    {
        $baseTables = 0;
        $views = 0;
        $stmt = $this->db->query('SHOW FULL TABLES');
        while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
            $type = strtoupper(trim((string) ($row[1] ?? 'BASE TABLE')));
            if ($type === 'VIEW') {
                $views++;
            } else {
                $baseTables++;
            }
        }

        $uploadFiles = 0;
        $uploadBytes = 0;
        $realBase = realpath($this->uploadsDir);
        if ($realBase !== false && is_dir($realBase)) {
            $basePrefix = rtrim($realBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
            $it = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($realBase, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::LEAVES_ONLY
            );
            foreach ($it as $fileInfo) {
                if (!$fileInfo instanceof SplFileInfo || !$fileInfo->isFile()) {
                    continue;
                }
                if ($fileInfo->getFilename() === '.DS_Store') {
                    continue;
                }
                $realFile = $fileInfo->getRealPath();
                if ($realFile === false || !str_starts_with($realFile, $basePrefix)) {
                    continue;
                }
                $relPath = str_replace('\\', '/', substr($realFile, strlen($basePrefix)));
                if (str_starts_with($relPath, 'tmp_restore/') || str_starts_with($relPath, 'asset_tmp/')) {
                    continue;
                }
                $uploadFiles++;
                $uploadBytes += (int) $fileInfo->getSize();
            }
        }

        return [
            'base_tables' => $baseTables,
            'views' => $views,
            'upload_files' => $uploadFiles,
            'upload_bytes' => $uploadBytes,
        ];
    }

    private static function quoteIdentifier(string $identifier): string
    {
        return '`' . str_replace('`', '``', $identifier) . '`';
    }

    private static function normalizeCreateViewSql(string $rawSql, string $viewName): string
    {
        $qView = self::quoteIdentifier($viewName);
        if (preg_match('/\bAS\s+(SELECT\b.*)$/is', $rawSql, $matches) === 1) {
            return "CREATE OR REPLACE VIEW {$qView} AS " . rtrim($matches[1], "; \t\n\r\0\x0B");
        }
        $rewritten = preg_replace(
            '/^CREATE\s+(?:OR\s+REPLACE\s+)?(?:ALGORITHM=\S+\s+)?(?:DEFINER=\S+\s+)?(?:SQL\s+SECURITY\s+\S+\s+)?VIEW\s+/i',
            'CREATE OR REPLACE VIEW ',
            trim($rawSql)
        );
        return rtrim((string) $rewritten, "; \t\n\r\0\x0B");
    }

    private static function looksLikeTextSql(string $content): bool
    {
        $head = substr($content, 0, 16);
        foreach (["%PDF", "\x89PNG", "\xFF\xD8\xFF", "PK\x03\x04", "\x7FELF", "MZ"] as $magic) {
            if (str_starts_with($head, $magic)) {
                return false;
            }
        }
        return preg_match('/\b(CREATE|INSERT|DROP|SET|ALTER|UPDATE|DELETE|REPLACE|USE|BEGIN|COMMIT)\b/i', $content) === 1;
    }

    /**
     * Detect dangerous MySQL primitives and enforce a strict restore statement allowlist
     * outside quoted string literals, backticks, and standard comments.
     */
    private static function findDangerousSqlPrimitive(string $statement): ?string
    {
        $masked = trim(self::stripLiteralsAndComments($statement));
        if ($masked === '') {
            return null;
        }

        // Reject dangerous primitives anywhere inside the statement (including subqueries & conditional comments)
        $patterns = [
            '/\bINTO\s+(?:OUTFILE|DUMPFILE)\b/i' => 'INTO OUTFILE/DUMPFILE',
            '/\bLOAD\s+DATA\b/i' => 'LOAD DATA',
            '/\bLOAD\s+XML\b/i' => 'LOAD XML',
            '/\bLOAD_FILE\s*\(/i' => 'LOAD_FILE()',
            '/\bSET\s+(?:GLOBAL|PERSIST|PERSIST_ONLY)\b/i' => 'SET GLOBAL/PERSIST',
            '/@@(?:global|persist)\b/i' => '@@global/@@persist',
            '/\bDEFINER\s*=/i' => 'DEFINER=',
            '/\b(?:GRANT|REVOKE)\b/i' => 'GRANT/REVOKE',
            '/\b(?:INSTALL|UNINSTALL)\s+PLUGIN\b/i' => 'INSTALL/UNINSTALL PLUGIN',
            '/\b(?:SHUTDOWN|FLUSH)\b/i' => 'SHUTDOWN/FLUSH',
            '/\bCREATE\s+(?:OR\s+REPLACE\s+)?(?:DEFINER\s*=\S+\s+)?(?:TRIGGER|EVENT|PROCEDURE|FUNCTION|USER)\b/i' => 'CREATE TRIGGER/EVENT/ROUTINE/USER',
            '/\b(?:ALTER|DROP)\s+(?:USER|EVENT|TRIGGER|PROCEDURE|FUNCTION)\b/i' => 'ALTER/DROP USER/EVENT/TRIGGER/ROUTINE',
        ];

        foreach ($patterns as $regex => $label) {
            if (preg_match($regex, $masked) === 1) {
                return $label;
            }
        }

        // Strict statement allowlist matching BackupService::generateSqlDump() output
        $allowlist = [
            '/^SET\s+(?:SESSION\s+)?(?:FOREIGN_KEY_CHECKS|SQL_MODE|TIME_ZONE|NAMES|CHARACTER\s+SET|AUTOCOMMIT)\b/i',
            '/^DROP\s+TABLE\s+IF\s+EXISTS\b/i',
            '/^CREATE\s+TABLE\b/i',
            '/^INSERT\s+(?:IGNORE\s+)?INTO\b/i',
            '/^CREATE\s+(?:OR\s+REPLACE\s+)?VIEW\b/i',
            '/^(?:LOCK\s+TABLES|UNLOCK\s+TABLES|START\s+TRANSACTION|BEGIN|COMMIT)\b/i',
        ];

        foreach ($allowlist as $allowedRegex) {
            if (preg_match($allowedRegex, $masked) === 1) {
                return null;
            }
        }

        return 'Perintah SQL di luar allowlist restore';
    }

    /**
     * Replace quoted string literals, backticked identifiers, and standard SQL comments with spaces.
     * Conditional MySQL comments (`/*!...`) expose their inner tokens so primitives cannot hide inside them.
     */
    private static function stripLiteralsAndComments(string $sql): string
    {
        $len = strlen($sql);
        $out = '';
        $inSingle = false;
        $inDouble = false;
        $inBacktick = false;
        $inLineComment = false;
        $inBlockComment = false;
        $inConditionalComment = false;

        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            $next = ($i + 1 < $len) ? $sql[$i + 1] : '';

            if ($inLineComment) {
                if ($ch === "\n") {
                    $inLineComment = false;
                    $out .= "\n";
                } else {
                    $out .= ' ';
                }
                continue;
            }

            if ($inBlockComment) {
                if ($ch === '*' && $next === '/') {
                    $i++;
                    $inBlockComment = false;
                    $out .= '  ';
                } else {
                    $out .= ($ch === "\n") ? "\n" : ' ';
                }
                continue;
            }

            if ($inConditionalComment && $ch === '*' && $next === '/') {
                $i++;
                $inConditionalComment = false;
                $out .= '  ';
                continue;
            }

            if (!$inSingle && !$inDouble && !$inBacktick) {
                if ($ch === '#') {
                    $inLineComment = true;
                    $out .= ' ';
                    continue;
                }
                if ($ch === '-' && $next === '-' && ($i + 2 >= $len || ctype_space($sql[$i + 2]))) {
                    $inLineComment = true;
                    $i++;
                    $out .= '  ';
                    continue;
                }
                if ($ch === '/' && $next === '*') {
                    if ($i + 2 < $len && $sql[$i + 2] === '!') {
                        $inConditionalComment = true;
                        $i += 2;
                        $out .= '   ';
                        // Skip optional MySQL version digits right after /*!
                        while ($i + 1 < $len && ctype_digit($sql[$i + 1])) {
                            $i++;
                            $out .= ' ';
                        }
                    } else {
                        $inBlockComment = true;
                        $i++;
                        $out .= '  ';
                    }
                    continue;
                }
            }

            if ($inSingle) {
                if ($ch === '\\') {
                    $i++;
                    $out .= '  ';
                    continue;
                }
                if ($ch === "'") {
                    if ($next === "'") {
                        $i++;
                        $out .= '  ';
                        continue;
                    }
                    $inSingle = false;
                }
                $out .= ' ';
                continue;
            }

            if ($inDouble) {
                if ($ch === '\\') {
                    $i++;
                    $out .= '  ';
                    continue;
                }
                if ($ch === '"') {
                    if ($next === '"') {
                        $i++;
                        $out .= '  ';
                        continue;
                    }
                    $inDouble = false;
                }
                $out .= ' ';
                continue;
            }

            if ($inBacktick) {
                if ($ch === '`') {
                    if ($next === '`') {
                        $i++;
                        $out .= '  ';
                        continue;
                    }
                    $inBacktick = false;
                }
                $out .= ' ';
                continue;
            }

            if ($ch === "'") {
                $inSingle = true;
                $out .= ' ';
                continue;
            }
            if ($ch === '"') {
                $inDouble = true;
                $out .= ' ';
                continue;
            }
            if ($ch === '`') {
                $inBacktick = true;
                $out .= ' ';
                continue;
            }

            $out .= $ch;
        }

        return $out;
    }

    /**
     * Split SQL script into executable statements respecting quotes, backticks, escapes, and comments.
     *
     * @return array<int, string>
     */
    private static function splitSqlStatements(string $sql): array
    {
        $len = strlen($sql);
        $statements = [];
        $buffer = '';
        $inSingle = false;
        $inDouble = false;
        $inBacktick = false;
        $inLineComment = false;
        $inBlockComment = false;
        $preserveBlock = false;

        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            $next = ($i + 1 < $len) ? $sql[$i + 1] : '';

            if ($inLineComment) {
                if ($ch === "\n") {
                    $inLineComment = false;
                    $buffer .= "\n";
                }
                continue;
            }

            if ($inBlockComment) {
                if ($preserveBlock) {
                    $buffer .= $ch;
                }
                if ($ch === '*' && $next === '/') {
                    if ($preserveBlock) {
                        $buffer .= '/';
                    }
                    $i++;
                    $inBlockComment = false;
                    $preserveBlock = false;
                }
                continue;
            }

            if (!$inSingle && !$inDouble && !$inBacktick) {
                if ($ch === '#') {
                    $inLineComment = true;
                    continue;
                }
                if ($ch === '-' && $next === '-' && ($i + 2 >= $len || ctype_space($sql[$i + 2]))) {
                    $inLineComment = true;
                    $i++;
                    continue;
                }
                if ($ch === '/' && $next === '*') {
                    $inBlockComment = true;
                    $preserveBlock = ($i + 2 < $len && $sql[$i + 2] === '!');
                    if ($preserveBlock) {
                        $buffer .= '/*';
                    }
                    $i++;
                    continue;
                }
            }

            if ($ch === '\\' && ($inSingle || $inDouble)) {
                $buffer .= $ch;
                if ($i + 1 < $len) {
                    $buffer .= $sql[++$i];
                }
                continue;
            }

            if ($ch === "'" && !$inDouble && !$inBacktick) {
                $inSingle = !$inSingle;
                $buffer .= $ch;
                continue;
            }

            if ($ch === '"' && !$inSingle && !$inBacktick) {
                $inDouble = !$inDouble;
                $buffer .= $ch;
                continue;
            }

            if ($ch === '`' && !$inSingle && !$inDouble) {
                $inBacktick = !$inBacktick;
                $buffer .= $ch;
                continue;
            }

            if ($ch === ';' && !$inSingle && !$inDouble && !$inBacktick) {
                $trimmed = trim($buffer);
                if ($trimmed !== '') {
                    $statements[] = $trimmed;
                }
                $buffer = '';
                continue;
            }

            $buffer .= $ch;
        }

        $tail = trim($buffer);
        if ($tail !== '') {
            $statements[] = $tail;
        }

        return $statements;
    }
}
