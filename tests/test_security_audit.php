<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Forbidden');
}

require_once __DIR__ . '/bootstrap.php';

/**
 * Strip JS comments (// and /* *\/), string literals ('...', "..."),
 * regex literals (/.../), and template literal text outside ${...} expressions.
 * Preserves:
 *   - expressions inside template literal `${...}` interpolations (recursively via stack)
 *   - simple quoted/template keys inside bracket access (e.g. window['alert']()
 * so native dialog scans avoid false positives in prose/comments without blind spots.
 */
function stripJsCommentsAndStrings(string $code): string
{
    $len = strlen($code);
    $out = '';
    $i = 0;
    // Stack of frames: ['mode' => 'code'|'template', 'braceDepth' => int]
    $stack = [['mode' => 'code', 'braceDepth' => 0]];
    $canStartRegex = true;
    $lastNonWs = '';
    $lastWord = '';

    $regexKeywords = [
        'return', 'typeof', 'void', 'delete', 'throw', 'case',
        'in', 'instanceof', 'new', 'of', 'do', 'else', 'yield', 'await',
    ];
    $regexPrevChars = ['=', '(', '[', ',', ':', ';', '!', '&', '|', '?', '{', '}', '~', '^', '+', '-', '*', '%', '<', '>'];

    while ($i < $len) {
        $frameIdx = count($stack) - 1;
        $mode = $stack[$frameIdx]['mode'];
        $ch = $code[$i];
        $next = ($i + 1 < $len) ? $code[$i + 1] : '';

        if ($mode === 'template') {
            if ($ch === '\\') {
                if ($next === "\n") {
                    $out .= "\n";
                }
                $i += 2;
                continue;
            }
            if ($ch === '$' && $next === '{') {
                $i += 2;
                $stack[] = ['mode' => 'code', 'braceDepth' => 1];
                $out .= ' (';
                $canStartRegex = true;
                $lastNonWs = '(';
                $lastWord = '';
                continue;
            }
            if ($ch === '`') {
                $i++;
                array_pop($stack);
                $out .= '""';
                $canStartRegex = false;
                $lastNonWs = '"';
                $lastWord = '';
                continue;
            }
            if ($ch === "\n") {
                $out .= "\n";
            }
            $i++;
            continue;
        }

        // Single-line comment
        if ($ch === '/' && $next === '/') {
            $i += 2;
            while ($i < $len && $code[$i] !== "\n") {
                $i++;
            }
            $out .= "\n";
            continue;
        }
        // Multi-line comment
        if ($ch === '/' && $next === '*') {
            $i += 2;
            while ($i + 1 < $len && !($code[$i] === '*' && $code[$i + 1] === '/')) {
                if ($code[$i] === "\n") {
                    $out .= "\n";
                }
                $i++;
            }
            $i += 2;
            $out .= ' ';
            continue;
        }

        // Regex literal (when '/' is allowed to begin a regex rather than division)
        if ($ch === '/' && $canStartRegex) {
            $i++;
            $inCharClass = false;
            while ($i < $len) {
                $rc = $code[$i];
                if ($rc === '\\') {
                    $i += 2;
                    continue;
                }
                if ($rc === '[') {
                    $inCharClass = true;
                    $i++;
                    continue;
                }
                if ($rc === ']') {
                    $inCharClass = false;
                    $i++;
                    continue;
                }
                if ($rc === '/' && !$inCharClass) {
                    $i++;
                    while ($i < $len && ctype_alpha($code[$i])) {
                        $i++;
                    }
                    break;
                }
                if ($rc === "\n") {
                    // Unterminated regex literal on newline; stop safely
                    $out .= "\n";
                    $i++;
                    break;
                }
                $i++;
            }
            $out .= '/re/';
            $canStartRegex = false;
            $lastNonWs = '/';
            $lastWord = '';
            continue;
        }

        // Quoted strings ('...' / "...") — preserve simple dialog keys immediately after '['
        if ($ch === "'" || $ch === '"') {
            $quote = $ch;
            $start = $i + 1;
            $i++;
            $rawContent = '';
            while ($i < $len) {
                if ($code[$i] === '\\') {
                    $rawContent .= substr($code, $i, 2);
                    $i += 2;
                    continue;
                }
                if ($code[$i] === $quote) {
                    $i++;
                    break;
                }
                if ($code[$i] === "\n") {
                    $out .= "\n";
                }
                $rawContent .= $code[$i];
                $i++;
            }
            if ($lastNonWs === '[' && in_array(trim($rawContent), ['alert', 'confirm', 'prompt'], true)) {
                $out .= $quote . trim($rawContent) . $quote;
            } else {
                $out .= '""';
            }
            $canStartRegex = false;
            $lastNonWs = '"';
            $lastWord = '';
            continue;
        }

        // Template literal start (`...`)
        if ($ch === '`') {
            // Preserve simple dialog template key immediately after '[' (e.g. window[`alert`](1))
            if ($lastNonWs === '[') {
                $closePos = strpos($code, '`', $i + 1);
                if ($closePos !== false) {
                    $tplBody = substr($code, $i + 1, $closePos - $i - 1);
                    if (!str_contains($tplBody, '${') && !str_contains($tplBody, '\\') && in_array(trim($tplBody), ['alert', 'confirm', 'prompt'], true)) {
                        $out .= '`' . trim($tplBody) . '`';
                        $i = $closePos + 1;
                        $canStartRegex = false;
                        $lastNonWs = '`';
                        $lastWord = '';
                        continue;
                    }
                }
            }
            $i++;
            $stack[] = ['mode' => 'template', 'braceDepth' => 0];
            $out .= '""';
            continue;
        }

        // Track brace depth for code embedded inside template literal ${...}
        if ($ch === '{') {
            if ($stack[$frameIdx]['braceDepth'] > 0) {
                $stack[$frameIdx]['braceDepth']++;
            }
            $out .= $ch;
            $i++;
            $canStartRegex = true;
            $lastNonWs = '{';
            $lastWord = '';
            continue;
        }
        if ($ch === '}') {
            if ($stack[$frameIdx]['braceDepth'] > 0) {
                $stack[$frameIdx]['braceDepth']--;
                if ($stack[$frameIdx]['braceDepth'] === 0) {
                    array_pop($stack);
                    $out .= ') ';
                    $i++;
                    continue;
                }
            }
            $out .= $ch;
            $i++;
            $canStartRegex = true;
            $lastNonWs = '}';
            $lastWord = '';
            continue;
        }

        // Identifiers / keywords
        if (ctype_alpha($ch) || $ch === '_' || $ch === '$') {
            $word = '';
            while ($i < $len && (ctype_alnum($code[$i]) || $code[$i] === '_' || $code[$i] === '$')) {
                $word .= $code[$i];
                $i++;
            }
            $out .= $word;
            $lastWord = $word;
            $lastNonWs = $word[strlen($word) - 1];
            $canStartRegex = in_array($word, $regexKeywords, true);
            continue;
        }

        // Numbers
        if (ctype_digit($ch)) {
            while ($i < $len && (ctype_alnum($code[$i]) || $code[$i] === '.' || $code[$i] === '_')) {
                $out .= $code[$i];
                $i++;
            }
            $canStartRegex = false;
            $lastNonWs = '0';
            $lastWord = '';
            continue;
        }

        // Handle ++ / -- as postfix/prefix without flipping regex state wrongly
        if (($ch === '+' && $next === '+') || ($ch === '-' && $next === '-')) {
            $out .= $ch . $next;
            $i += 2;
            $canStartRegex = false;
            $lastNonWs = $ch;
            $lastWord = '';
            continue;
        }

        $out .= $ch;
        $i++;
        if (!ctype_space($ch)) {
            $lastNonWs = $ch;
            $lastWord = '';
            $canStartRegex = in_array($ch, $regexPrevChars, true);
        }
    }

    return $out;
}

/**
 * Extract HTML/inline-JS portions from a PHP view by replacing PHP blocks via token_get_all()
 * with a non-literal placeholder so PHP quotes/tags cannot desync JS or HTML attribute parsing.
 */
function replacePhpBlocksWithPlaceholder(string $phpSource): string
{
    $tokens = token_get_all($phpSource);
    $out = '';
    $inPhp = false;

    foreach ($tokens as $tok) {
        if (is_array($tok)) {
            $id = $tok[0];
            $text = $tok[1];
            if ($id === T_INLINE_HTML) {
                $out .= $text;
                continue;
            }
            if ($id === T_OPEN_TAG || $id === T_OPEN_TAG_WITH_ECHO) {
                $inPhp = true;
                $out .= '__PHP__';
                continue;
            }
            if ($id === T_CLOSE_TAG) {
                $inPhp = false;
                continue;
            }
            if ($inPhp && str_contains($text, "\n")) {
                $out .= str_repeat("\n", substr_count($text, "\n"));
            }
        }
    }

    return $out;
}

/**
 * Return true if JS code contains a forbidden native dialog call:
 * bare alert(/confirm(/prompt(, window/globalThis/self/top/parent dot access,
 * or bracket access window['alert'](/window["confirm"]( /window[`prompt`](.
 */
function hasNativeDialogCall(string $js): bool
{
    $stripped = stripJsCommentsAndStrings($js);
    $pattern = '/(?:\b(?:alert|confirm|prompt)\s*\(|\[\s*[\'"`](?:alert|confirm|prompt)[\'"`]\s*\]\s*\()/';
    return preg_match($pattern, $stripped) === 1;
}

/**
 * Scan HTML/PHP view source for forbidden native JS dialogs in BOTH:
 *   1. <script>...</script> blocks
 *   2. Inline HTML event handler attributes (on[a-z]+="...", on[a-z]+='...', unquoted)
 */
function findNativeDialogInViewHtml(string $phpSource): ?string
{
    $html = replacePhpBlocksWithPlaceholder($phpSource);

    // Strip HTML comments before scanning tags/handlers
    $htmlNoComments = (string) preg_replace('/<!--.*?-->/s', '', $html);

    // 1. Scan inline <script> blocks
    if (preg_match_all('/<script\b[^>]*>(.*?)<\/script>/is', $htmlNoComments, $scriptBlocks)) {
        foreach ($scriptBlocks[1] as $block) {
            if (hasNativeDialogCall($block)) {
                return 'inline <script> block';
            }
        }
    }

    // 2. Scan inline event handlers on non-<script> markup
    $markupOnly = (string) preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $htmlNoComments);
    if (preg_match_all('/<[a-zA-Z][^>]*>/s', $markupOnly, $tags)) {
        foreach ($tags[0] as $tag) {
            if (preg_match_all('/\bon[a-z]+\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'>]+))/i', $tag, $handlers, PREG_SET_ORDER)) {
                foreach ($handlers as $h) {
                    $rawHandler = ($h[1] !== '') ? $h[1] : (($h[2] !== '') ? $h[2] : ($h[3] ?? ''));
                    $decoded = html_entity_decode($rawHandler, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    if (hasNativeDialogCall($decoded)) {
                        return 'inline HTML event handler attribute';
                    }
                }
            }
        }
    }

    return null;
}

/**
 * Recursively collect files matching extensions under a directory.
 *
 * @param array<int, string> $exts
 * @param array<int, string> $excludePrefixes
 * @return array<int, string>
 */
function collectActiveFiles(string $dir, array $exts, array $excludePrefixes = []): array
{
    $result = [];
    if (!is_dir($dir)) {
        return $result;
    }
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($it as $file) {
        if (!$file instanceof SplFileInfo || !$file->isFile()) {
            continue;
        }
        $abs = $file->getPathname();
        $rel = ltrim(substr($abs, strlen(SARSIP_ROOT)), '/');
        $skip = false;
        foreach ($excludePrefixes as $prefix) {
            if ($rel === $prefix || str_starts_with($rel, $prefix . '/')) {
                $skip = true;
                break;
            }
        }
        if ($skip) {
            continue;
        }
        $ext = strtolower($file->getExtension());
        if (in_array($ext, $exts, true)) {
            $result[] = $abs;
        }
    }
    sort($result);
    return $result;
}

/**
 * Assert rendered HTML/stderr contains no PHP runtime warnings, notices, deprecations, or fatals.
 */
function assertNoPhpErrors(string $body, string $stderr, string $label): void
{
    $patterns = [
        '/\bFatal error:/i',
        '/\bParse error:/i',
        '/\bWarning:\s+/i',
        '/\bNotice:\s+/i',
        '/\bDeprecated:\s+/i',
        '/Uncaught\s+(Error|Exception|PDOException|TypeError)/i',
    ];
    foreach ($patterns as $pat) {
        if (preg_match($pat, $stderr) === 1) {
            throw new RuntimeException("{$label}: PHP error in stderr: " . trim(substr($stderr, 0, 400)));
        }
        if (preg_match($pat, $body) === 1) {
            preg_match($pat, $body, $m, PREG_OFFSET_CAPTURE);
            $offset = max(0, (int) $m[0][1] - 40);
            $snippet = trim(substr(strip_tags($body), $offset, 240));
            throw new RuntimeException("{$label}: PHP error in output: {$snippet}");
        }
    }
}

/**
 * Dispatch an HTTP route in an isolated PHP subprocess without touching plaintext credentials.
 *
 * @param array<string, mixed> $get
 * @return array{status: int, body: string, stderr: string, location: string}
 */
function dispatchAuditRoute(?string $role, int $userId, array $get, string $method = 'GET', array $post = [], bool $sendCsrf = false): array
{
    $marker = '__ESAR_AUDIT_HTTP_STATUS__:';
    $csrf = bin2hex(random_bytes(32));

    $payload = base64_encode(json_encode([
        'root' => SARSIP_ROOT,
        'role' => $role,
        'userId' => $userId,
        'csrf' => $csrf,
        'get' => $get,
        'method' => strtoupper($method),
        'post' => $post,
        'sendCsrf' => $sendCsrf,
        'marker' => $marker,
    ], JSON_THROW_ON_ERROR));

    $runner = <<<'PHP'
$cfg = json_decode(base64_decode($argv[1]), true, 512, JSON_THROW_ON_ERROR);
define('SARSIP_ROOT', $cfg['root']);
if (is_file(SARSIP_ROOT . '/vendor/autoload.php')) {
    require_once SARSIP_ROOT . '/vendor/autoload.php';
}
require_once SARSIP_ROOT . '/config/app.php';
require_once SARSIP_ROOT . '/config/database.php';
require_once SARSIP_ROOT . '/core/Model.php';
require_once SARSIP_ROOT . '/core/Controller.php';
require_once SARSIP_ROOT . '/core/Router.php';
require_once SARSIP_ROOT . '/helpers/SecurityHelper.php';
require_once SARSIP_ROOT . '/helpers/AppUrlHelper.php';
require_once SARSIP_ROOT . '/helpers/DateHelper.php';
require_once SARSIP_ROOT . '/helpers/TerbilangHelper.php';
require_once SARSIP_ROOT . '/helpers/FlashHelper.php';
require_once SARSIP_ROOT . '/helpers/UploadHelper.php';
require_once SARSIP_ROOT . '/helpers/CsrfHelper.php';
require_once SARSIP_ROOT . '/helpers/AuthHelper.php';
require_once SARSIP_ROOT . '/helpers/DocStyleHelper.php';

spl_autoload_register(static function (string $class): void {
    if (preg_match('/^[A-Z][a-zA-Z0-9]*$/', $class) !== 1) {
        return;
    }
    if (str_ends_with($class, 'Model')) {
        $file = SARSIP_ROOT . '/models/' . $class . '.php';
    } elseif (str_ends_with($class, 'Service')) {
        $file = SARSIP_ROOT . '/services/' . $class . '.php';
    } elseif (str_ends_with($class, 'Controller')) {
        $file = SARSIP_ROOT . '/controllers/' . $class . '.php';
    } else {
        return;
    }
    if (is_file($file)) {
        require_once $file;
    }
});

$_GET = $cfg['get'];
$_POST = $cfg['post'];
if (!empty($cfg['sendCsrf'])) {
    $_POST['_csrf'] = $cfg['csrf'];
    $_SERVER['HTTP_X_CSRF_TOKEN'] = $cfg['csrf'];
}
$_SERVER['REQUEST_METHOD'] = $cfg['method'];
$_SERVER['HTTP_HOST'] = 'sarsip.test';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['HTTP_ACCEPT'] = isset($cfg['get']['api']) ? 'application/json' : 'text/html';
$_SESSION = ['_csrf_token' => $cfg['csrf']];
if ($cfg['role'] !== null) {
    $_SESSION['auth_user'] = [
        'id_user' => (int) $cfg['userId'],
        'username' => 'audit_' . $cfg['role'],
        'nama_lengkap' => 'Audit ' . $cfg['role'],
        'role' => $cfg['role'],
    ];
}

register_shutdown_function(static function () use ($cfg): void {
    $code = http_response_code();
    $location = '';
    foreach (headers_list() as $hdr) {
        if (stripos($hdr, 'Location:') === 0) {
            $location = trim(substr($hdr, 9));
        }
    }
    echo "\n" . $cfg['marker'] . json_encode([
        'status' => $code === false ? 200 : $code,
        'location' => $location,
    ]);
});

ob_start();
try {
    Router::dispatch();
} finally {
    echo (string) ob_get_clean();
}
PHP;

    $cmd = escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($runner) . ' ' . escapeshellarg($payload);
    $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $proc = proc_open($cmd, $descriptors, $pipes, SARSIP_ROOT);
    if (!is_resource($proc)) {
        throw new RuntimeException('Failed to spawn audit subprocess');
    }
    fclose($pipes[0]);
    $stdout = (string) stream_get_contents($pipes[1]);
    $stderr = (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($proc);

    $pos = strrpos($stdout, $marker);
    $status = 0;
    $location = '';
    $body = $stdout;
    if ($pos !== false) {
        $meta = json_decode(trim(substr($stdout, $pos + strlen($marker))), true);
        if (is_array($meta)) {
            $status = (int) ($meta['status'] ?? 0);
            $location = (string) ($meta['location'] ?? '');
        }
        $body = substr($stdout, 0, $pos);
    }

    return ['status' => $status, 'body' => $body, 'stderr' => $stderr, 'location' => $location];
}

// =========================================================================
// 1. Legacy File Removal Check
// =========================================================================
$mustNotExist = [
    'controllers/cek_login.php',
    'controllers/logout.php',
    'controllers/ajax_search.php',
    'controllers/download_template_pegawai.php',
    'controllers/proses_backup.php',
    'controllers/proses_cuti.php',
    'controllers/proses_dokumen.php',
    'controllers/proses_pegawai.php',
    'controllers/proses_pejabat.php',
    'controllers/proses_pengaturan.php',
    'controllers/proses_profil.php',
    'controllers/proses_tools.php',
    'controllers/proses_ttd.php',
    'controllers/proses_upload.php',
    'controllers/proses_user.php',
    'logic/backup_data.php',
    'logic/dashboard_data.php',
    'components/doc_toolbar.php',
    'assets/theme.css',
    'config/koneksi.php',
    'cookies.txt',
    'server_log.txt',
];
foreach ($mustNotExist as $rel) {
    assertTrue(!file_exists(SARSIP_ROOT . '/' . $rel), "Legacy file must be removed: {$rel}");
}
$rootViewFiles = glob(SARSIP_ROOT . '/views/*.php') ?: [];
assertSame([], $rootViewFiles, 'Root legacy views/*.php must all be removed');
echo "[PASS] 1. Legacy procedural/Bootstrap files removed\n";

// =========================================================================
// 2.0 Scanner Self-Tests (verify no blind spots on synthetic strings)
// =========================================================================
assertTrue(hasNativeDialogCall('const msg = `hello ${alert(1)}`;'), 'Scanner must catch dialog inside template literal ${...}');
assertTrue(hasNativeDialogCall('const nested = `${`inner ${confirm(2)}`}`;'), 'Scanner must catch dialog inside nested template literal ${...}');
assertTrue(hasNativeDialogCall("const re = /'/; alert('boom');"), 'Scanner must not desync on single quote inside regex literal');
assertTrue(hasNativeDialogCall('const re = /\\/\\*/; confirm("boom");'), 'Scanner must not desync on comment opener inside regex literal');
assertTrue(hasNativeDialogCall('const re = /[/*]/; confirm("boom");'), 'Scanner must not desync on /* inside regex char class');
assertTrue(hasNativeDialogCall('const re = /`/; prompt(1);'), 'Scanner must not desync on backtick inside regex literal');
assertTrue(hasNativeDialogCall("const re = /\"/; const x = a / b; alert(1);"), 'Scanner must handle double quote regex and division before dialog');
assertTrue(hasNativeDialogCall("window['alert']('x');"), 'Scanner must catch single-quoted bracket access window[\'alert\']()');
assertTrue(hasNativeDialogCall('window["confirm"]("x");'), 'Scanner must catch double-quoted bracket access window["confirm"]()');
assertTrue(hasNativeDialogCall('globalThis[`prompt`]("x");'), 'Scanner must catch backtick bracket access globalThis[`prompt`]()');
assertTrue(findNativeDialogInViewHtml('<button onclick="return confirm(\'Hapus?\')">X</button>') !== null, 'Scanner must catch inline onclick confirm()');
assertTrue(findNativeDialogInViewHtml('<button onclick="return confirm(\'Hapus <?= $nama ?>?\')">X</button>') !== null, 'Scanner must catch inline onclick confirm() with PHP tag');
assertTrue(findNativeDialogInViewHtml('<a href="#" onmouseover="window[\'alert\'](1)">X</a>') !== null, 'Scanner must catch inline event handler bracket access');
assertTrue(findNativeDialogInViewHtml('<button onclick="return &#99;onfirm(\'x\')">X</button>') !== null, 'Scanner must catch HTML-entity-encoded inline handler dialog');
assertTrue(findNativeDialogInViewHtml('<script><?php $q = "don\'t"; ?> alert(1);</script>') !== null, 'Scanner must not desync on PHP quotes inside <script>');
assertTrue(findNativeDialogInViewHtml('<script>const s = `ok ${window["prompt"](1)}`;</script>') !== null, 'Scanner must catch template + bracket call inside <script>');

// Negative self-tests (must not false-positive)
assertTrue(!hasNativeDialogCall('// alert(1) in comment'), 'Scanner must ignore single-line comment');
assertTrue(!hasNativeDialogCall("/* window['confirm'](1) */"), 'Scanner must ignore multi-line comment');
assertTrue(!hasNativeDialogCall('const s = "Please confirm(this) before saving";'), 'Scanner must ignore string literal prose');
assertTrue(!hasNativeDialogCall('const t = `plain text alert(1) without interpolation`;'), 'Scanner must ignore plain template literal text');
assertTrue(!hasNativeDialogCall('const re = /[\'"`]/; const ok = `safe ${1 + 2}`;'), 'Scanner must allow regexes and safe template expressions');
assertTrue(findNativeDialogInViewHtml('<button onclick="return App.confirmDelete(1)">X</button>') === null, 'Scanner must allow custom App.confirmDelete handler');
assertTrue(findNativeDialogInViewHtml('<!-- <button onclick="alert(1)">X</button> -->') === null, 'Scanner must ignore HTML comments');
echo "[PASS] 2.0 Native-dialog scanner self-tests passed (16 positive, 7 negative synthetic cases)\n";

// =========================================================================
// 2. Static Security & Cleanliness Scan across active .php, .js, .css
// =========================================================================
$scanFiles = [SARSIP_ROOT . '/index.php'];
foreach (['config', 'core', 'helpers', 'models', 'services', 'controllers', 'views', 'database', 'assets'] as $dir) {
    $scanFiles = array_merge(
        $scanFiles,
        collectActiveFiles(
            SARSIP_ROOT . '/' . $dir,
            ['php', 'js', 'css'],
            [
                'vendor',
                'assets/vendor',
                'assets/js/pdf.min.js',
                'assets/js/pdf.worker.min.js',
                'assets/css/tailwind.css',
            ]
        )
    );
}
$scanFiles = array_values(array_unique($scanFiles));
assertTrue(count($scanFiles) > 50, 'Expected >50 active source files to scan');

$userModelMd5Count = 0;
foreach ($scanFiles as $abs) {
    $rel = ltrim(substr($abs, strlen(SARSIP_ROOT)), '/');
    $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
    $content = (string) file_get_contents($abs);

    // 2a. Forbidden mysqli_* procedural functions
    assertTrue(
        preg_match('/\bmysqli_(query|connect)\s*\(/i', $content) === 0,
        "Forbidden mysqli_query/mysqli_connect in {$rel}"
    );

    // 2b. Forbidden md5() calls outside UserModel::verifyAndRehash legacy rehash path
    $codeForFnScan = $content;
    if ($ext === 'php') {
        $tokens = token_get_all($content);
        $strippedPhp = '';
        foreach ($tokens as $tok) {
            if (is_array($tok)) {
                if (in_array($tok[0], [T_COMMENT, T_DOC_COMMENT, T_CONSTANT_ENCAPSED_STRING], true)) {
                    $strippedPhp .= str_repeat("\n", substr_count($tok[1], "\n"));
                    continue;
                }
                $strippedPhp .= $tok[1];
            } else {
                $strippedPhp .= $tok;
            }
        }
        $codeForFnScan = $strippedPhp;
    }

    if (preg_match_all('/\bmd5\s*\(/i', $codeForFnScan, $md5Matches, PREG_OFFSET_CAPTURE) > 0) {
        if ($rel === 'models/UserModel.php') {
            $userModelMd5Count += count($md5Matches[0]);
            $fnStart = strpos($codeForFnScan, 'function verifyAndRehash');
            $fnEnd = strpos($codeForFnScan, 'public function all', $fnStart ?: 0);
            assertTrue($fnStart !== false && $fnEnd !== false, 'UserModel::verifyAndRehash bounds missing');
            foreach ($md5Matches[0] as $m) {
                $off = (int) $m[1];
                assertTrue(
                    $off > $fnStart && $off < $fnEnd,
                    'md5() in models/UserModel.php must only appear inside verifyAndRehash()'
                );
            }
        } else {
            throw new RuntimeException("Forbidden md5() call in {$rel}");
        }
    }

    // 2c. Forbidden Bootstrap CDN references
    assertTrue(
        preg_match('/(cdn\.jsdelivr\.net\/npm\/bootstrap|bootstrap\.min\.css|bootstrap\.bundle)/i', $content) === 0,
        "Forbidden Bootstrap reference in {$rel}"
    );

    // 2d. Forbidden native JS dialogs in custom JS, inline <script> blocks, and inline HTML event handlers in views
    if ($ext === 'js') {
        assertTrue(
            !hasNativeDialogCall($content),
            "Forbidden native alert/confirm/prompt dialog in {$rel}"
        );
    } elseif ($ext === 'php' && str_starts_with($rel, 'views/')) {
        $hit = findNativeDialogInViewHtml($content);
        assertTrue(
            $hit === null,
            "Forbidden native alert/confirm/prompt dialog in {$hit} of {$rel}"
        );
    }

    // 2e. Forbidden direct uploads/ links in views
    if ($ext === 'php' && str_starts_with($rel, 'views/')) {
        assertTrue(
            preg_match('/<(?:a|iframe|img)\b[^>]*\b(?:href|src)\s*=\s*["\'][^"\']*uploads\//i', $content) === 0,
            "Forbidden direct uploads/ HTML link in {$rel}"
        );
        assertTrue(
            preg_match('/(?:AppUrlHelper::url|asset)\s*\(\s*["\']\/?uploads\//i', $content) === 0,
            "Forbidden direct uploads/ URL helper call in {$rel}"
        );
    }
}
assertSame(1, $userModelMd5Count, 'Expected exactly 1 legacy md5() call inside UserModel::verifyAndRehash');
echo "[PASS] 2. Static scan passed across " . count($scanFiles) . " active files (0 mysqli, 0 rogue md5, 0 native dialogs, 0 Bootstrap, 0 direct uploads links)\n";

// =========================================================================
// 3. Route Security Audit (config/routes.php)
// =========================================================================
/** @var array<string, array<string, array<string, mixed>>> $routes */
$routes = require SARSIP_ROOT . '/config/routes.php';
$mutatingCount = 0;
$publicMutatingAllowlist = ['cek_login', 'login'];

foreach ($routes as $group => $entries) {
    foreach ($entries as $name => $def) {
        $methods = is_array($def['method'] ?? null)
            ? array_map('strtoupper', $def['method'])
            : [strtoupper((string) ($def['method'] ?? 'GET'))];
        $hasMutatingMethod = count(array_intersect($methods, ['POST', 'PUT', 'PATCH', 'DELETE'])) > 0;
        $isApi = ($group === 'api');

        if ($hasMutatingMethod) {
            $mutatingCount++;
            assertSame(true, $def['csrf'] ?? null, "Route {$group}:{$name} must enforce csrf => true");
            if (!in_array($name, $publicMutatingAllowlist, true)) {
                $roles = $def['roles'] ?? null;
                assertTrue(
                    is_array($roles) && count($roles) > 0,
                    "Route {$group}:{$name} must declare explicit non-empty roles"
                );
            }
        } elseif ($isApi) {
            $roles = $def['roles'] ?? null;
            assertTrue(
                is_array($roles) && count($roles) > 0,
                "Route {$group}:{$name} must declare explicit non-empty roles"
            );
        }
    }
}
assertTrue($mutatingCount >= 30, "Expected >=30 mutating/API routes audited, got {$mutatingCount}");
echo "[PASS] 3. Route audit passed ({$mutatingCount} mutating/API routes enforce csrf => true and explicit roles)\n";

// =========================================================================
// 4. Web Server Defense-in-Depth Files (uploads/.htaccess & nginx.conf.sample)
// =========================================================================
$htaccessPath = SARSIP_ROOT . '/uploads/.htaccess';
assertTrue(is_file($htaccessPath), 'uploads/.htaccess must exist');
$htaccess = (string) file_get_contents($htaccessPath);
assertTrue(str_contains($htaccess, 'php_flag engine off'), 'uploads/.htaccess must turn PHP engine off');
assertTrue(
    str_contains($htaccess, 'Require all denied') && str_contains($htaccess, 'Deny from all'),
    'uploads/.htaccess must deny script access for Apache 2.4 and 2.2'
);
assertTrue(
    preg_match('/FilesMatch.*php/i', $htaccess) === 1,
    'uploads/.htaccess must block PHP extensions via FilesMatch'
);

$nginxPath = SARSIP_ROOT . '/nginx.conf.sample';
assertTrue(is_file($nginxPath), 'nginx.conf.sample must exist');
$nginx = (string) file_get_contents($nginxPath);
assertTrue(
    preg_match('/location\s+\^~\s+\/sarsip\/uploads\/\s*\{\s*deny all;/s', $nginx) === 1,
    'nginx.conf.sample must deny /sarsip/uploads/'
);
foreach (['config', 'core', 'helpers', 'models', 'services', 'controllers', 'views', 'database', 'vendor', 'node_modules', 'tests'] as $internalDir) {
    assertTrue(str_contains($nginx, $internalDir), "nginx.conf.sample must block internal directory: {$internalDir}");
}
assertTrue(str_contains($nginx, '(?:.*/)?\\.'), 'nginx.conf.sample must block nested dotfiles');
echo "[PASS] 4. Defense-in-depth configs verified (uploads/.htaccess & nginx.conf.sample)\n";

// =========================================================================
// 5. Authenticated 5-Role HTTP/Session Smoke Checks (zero plaintext passwords)
// =========================================================================
$pdo = Database::pdo();
$roleUserIds = [];
foreach ($pdo->query('SELECT id_user, role FROM users ORDER BY id_user ASC')->fetchAll() as $u) {
    $r = (string) $u['role'];
    if (!isset($roleUserIds[$r])) {
        $roleUserIds[$r] = (int) $u['id_user'];
    }
}
foreach (['administrator', 'admin', 'kepegawaian', 'keuangan', 'pengadaan'] as $reqRole) {
    assertTrue(isset($roleUserIds[$reqRole]), "Missing user row for role '{$reqRole}' in DB");
}

$roleMatrix = [
    'administrator' => [
        'allow' => [
            'dashboard', 'data_user', 'pengaturan', 'backup_restore',
            'data_dokumen', 'surat_arsip', 'penomoran_surat', 'laporan_arsip',
            'data_pegawai', 'riwayat_cuti', 'keuangan_dashboard', 'master_mak',
            'master_sbu', 'sppd_list', 'sppd_form', 'sppd_arsip', 'laporan_keuangan',
            'pengadaan_dashboard', 'pengadaan_kontrak', 'pengadaan_kontrak_form',
            'pengadaan_kontrak_dibatalkan', 'pengadaan_penyedia', 'pengadaan_kelengkapan',
            'pengadaan_template', 'laporan_pengadaan', 'cetak_laporan_pengadaan',
        ],
        'deny' => [],
    ],
    'admin' => [
        'allow' => [
            'dashboard', 'data_dokumen', 'surat_arsip', 'penomoran_surat',
            'tanda_tangan', 'tools_pdf', 'laporan_arsip', 'master_kategori', 'data_pejabat',
        ],
        'deny' => [
            'data_user', 'pengaturan', 'riwayat_cuti',
            'keuangan_dashboard', 'sppd_list', 'sppd_arsip', 'laporan_keuangan',
            'pengadaan_dashboard', 'pengadaan_kontrak', 'pengadaan_kontrak_dibatalkan',
            'pengadaan_penyedia', 'pengadaan_kelengkapan', 'pengadaan_template',
            'laporan_pengadaan', 'cetak_laporan_pengadaan',
        ],
    ],
    'kepegawaian' => [
        'allow' => [
            'dashboard', 'data_pegawai', 'data_hari_libur', 'hari_libur',
            'riwayat_cuti', 'rekap_cuti',
        ],
        'deny' => [
            'data_dokumen', 'surat_arsip', 'penomoran_surat',
            'data_user', 'keuangan_dashboard', 'sppd_list', 'sppd_arsip',
            'pengadaan_dashboard', 'pengadaan_kontrak', 'pengadaan_penyedia',
            'laporan_pengadaan',
        ],
    ],
    'keuangan' => [
        'allow' => [
            'dashboard', 'keuangan_dashboard', 'master_mak', 'master_sbu',
            'sppd_list', 'sppd_form', 'sppd_arsip', 'laporan_keuangan', 'data_pegawai', 'penomoran_surat',
        ],
        'deny' => [
            'data_dokumen', 'surat_arsip', 'riwayat_cuti',
            'data_user', 'pengaturan', 'backup_restore',
            'pengadaan_dashboard', 'pengadaan_kontrak', 'pengadaan_penyedia',
            'laporan_pengadaan',
        ],
    ],
    'pengadaan' => [
        'allow' => [
            'dashboard', 'profil', 'data_pejabat', 'penomoran_surat',
            'pengadaan_dashboard', 'pengadaan_kontrak', 'pengadaan_kontrak_form',
            'pengadaan_penyedia', 'pengadaan_kelengkapan', 'pengadaan_template',
            'pengadaan_kontrak_dibatalkan',
            'laporan_pengadaan', 'cetak_laporan_pengadaan',
        ],
        'deny' => [
            'data_dokumen', 'surat_arsip', 'arsip_aktif', 'arsip_inaktif', 'arsip_berkas',
            'laporan_arsip', 'tanda_tangan', 'tools_pdf', 'master_kategori',
            'data_pegawai', 'data_hari_libur', 'riwayat_cuti', 'rekap_cuti',
            'keuangan_dashboard', 'master_mak', 'master_sbu', 'sppd_list', 'sppd_form',
            'sppd_arsip', 'laporan_keuangan',
            'data_user', 'pengaturan', 'backup_restore',
        ],
    ],
];

$dataTablePages = [
    'administrator' => [
        'data_user', 'data_dokumen', 'penomoran_surat', 'data_pegawai',
        'riwayat_cuti', 'sppd_list', 'sppd_arsip', 'master_mak', 'master_sbu',
        'laporan_keuangan',
        'pengadaan_kontrak', 'pengadaan_penyedia', 'pengadaan_template', 'laporan_pengadaan',
    ],
    'pengadaan' => [
        'pengadaan_kontrak', 'pengadaan_penyedia', 'pengadaan_template', 'laporan_pengadaan',
    ],
];
$checkedRoutes = 0;
foreach ($roleMatrix as $role => $rules) {
    $uid = $roleUserIds[$role];
    foreach ($rules['allow'] as $page) {
        $res = dispatchAuditRoute($role, $uid, ['page' => $page]);
        assertSame(200, $res['status'], "Role {$role} GET ?page={$page} must return 200 (stderr: {$res['stderr']})");
        assertNoPhpErrors($res['body'], $res['stderr'], "Role {$role} ?page={$page}");
        assertTrue(!str_contains($res['body'], 'bootstrap.min.css'), "Role {$role} ?page={$page} must not reference Bootstrap");
        if (isset($dataTablePages[$role]) && in_array($page, $dataTablePages[$role], true)) {
            assertTrue(
                str_contains($res['body'], 'data-dt-root'),
                "Page ?page={$page} must include DataTablePro markup (data-dt-root)"
            );
        }
        if ($role === 'pengadaan' && $page === 'data_pejabat') {
            foreach (['action=pejabat_store', 'action=pejabat_update', 'action=pejabat_delete'] as $forbiddenForm) {
                assertTrue(!str_contains($res['body'], $forbiddenForm), "Role pengadaan data_pejabat must be read-only (found {$forbiddenForm})");
            }
        }
        if ($role === 'pengadaan' && $page === 'penomoran_surat') {
            foreach (['action=penomoran_generate', 'action=penomoran_delete'] as $forbiddenForm) {
                assertTrue(!str_contains($res['body'], $forbiddenForm), "Role pengadaan penomoran_surat must be read-only (found {$forbiddenForm})");
            }
        }
        $checkedRoutes++;
    }
    foreach ($rules['deny'] as $page) {
        $res = dispatchAuditRoute($role, $uid, ['page' => $page]);
        assertSame(403, $res['status'], "Role {$role} GET ?page={$page} must return 403");
        $checkedRoutes++;
    }
}

// Verify write-action RBAC denials (with valid CSRF so 403 is strictly RBAC)
$pengUid = $roleUserIds['pengadaan'];
foreach ([
    'pejabat_store', 'pejabat_update', 'pejabat_delete',
    'penomoran_generate', 'penomoran_delete',
    'pengadaan_kontrak_delete', 'pengadaan_kontrak_restore', 'pengadaan_kontrak_purge',
    'pengadaan_penyedia_delete', 'pengadaan_penyedia_doc_delete',
    'pengadaan_dok_delete_pdf',
] as $deniedAction) {
    $res = dispatchAuditRoute('pengadaan', $pengUid, ['action' => $deniedAction], 'POST', [], true);
    assertSame(403, $res['status'], "Role pengadaan POST ?action={$deniedAction} must return 403");
    $checkedRoutes++;
}
foreach (['admin', 'kepegawaian', 'keuangan'] as $otherRole) {
    $otherUid = $roleUserIds[$otherRole];
    $deniedActions = $otherRole === 'admin'
        ? ['pengadaan_kontrak_store', 'pengadaan_penyedia_store']
        : ['pengadaan_kontrak_store', 'pengadaan_penyedia_store', 'pengadaan_template_update'];
    foreach ($deniedActions as $deniedAction) {
        $res = dispatchAuditRoute($otherRole, $otherUid, ['action' => $deniedAction], 'POST', [], true);
        assertSame(403, $res['status'], "Role {$otherRole} POST ?action={$deniedAction} must return 403");
        $checkedRoutes++;
    }
    foreach (['pengadaan_nomor_unused', 'pengadaan_foto_list'] as $deniedApi) {
        $res = dispatchAuditRoute($otherRole, $otherUid, ['api' => $deniedApi], 'GET');
        assertSame(403, $res['status'], "Role {$otherRole} GET ?api={$deniedApi} must return 403");
        $checkedRoutes++;
    }
    $resUpload = dispatchAuditRoute($otherRole, $otherUid, ['api' => 'pengadaan_foto_upload'], 'POST', [], true);
    assertSame(403, $resUpload['status'], "Role {$otherRole} POST ?api=pengadaan_foto_upload must return 403");
    $checkedRoutes++;
    foreach (['pengadaan_foto_caption', 'pengadaan_foto_delete'] as $deniedFotoApi) {
        $resFoto = dispatchAuditRoute($otherRole, $otherUid, ['api' => $deniedFotoApi], 'POST', [], true);
        assertSame(403, $resFoto['status'], "Role {$otherRole} POST ?api={$deniedFotoApi} must return 403");
        $checkedRoutes++;
    }
}
foreach (['kepegawaian', 'keuangan'] as $deniedDelRole) {
    $resBatal = dispatchAuditRoute($deniedDelRole, $roleUserIds[$deniedDelRole], ['page' => 'pengadaan_kontrak_dibatalkan'], 'GET');
    assertSame(403, $resBatal['status'], "Role {$deniedDelRole} GET ?page=pengadaan_kontrak_dibatalkan must return 403");
    $checkedRoutes++;
}
// Verify POST pengadaan API routes reject missing CSRF token with 403 and mention Token CSRF
foreach (['pengadaan_foto_upload', 'pengadaan_foto_caption', 'pengadaan_foto_delete'] as $csrfApi) {
    $res = dispatchAuditRoute('pengadaan', $pengUid, ['api' => $csrfApi], 'POST', [], false);
    assertSame(403, $res['status'], "POST ?api={$csrfApi} without CSRF must return 403");
    assertTrue(str_contains($res['body'], 'Token CSRF'), "POST ?api={$csrfApi} CSRF denial must mention 'Token CSRF', got: {$res['body']}");
    $checkedRoutes++;
}

// Verify FileViewController 3 pengadaan scopes (unauth 403, non-pengadaan 403, authorized id=0 => 404, traversal => null)
if (!class_exists('FileViewController')) {
    require_once SARSIP_ROOT . '/controllers/FileViewController.php';
}
foreach (['pengadaan_arsip', 'pengadaan_rekanan', 'pengadaan_dokumentasi'] as $scope) {
    $unauth = FileViewController::authorizeAndResolve($scope, 1, 'inline', null, null, $pdo);
    assertSame(403, $unauth['status'], "FileViewController scope {$scope} unauthenticated must return 403");
    foreach (['admin', 'kepegawaian', 'keuangan'] as $otherRole) {
        $denied = FileViewController::authorizeAndResolve($scope, 1, 'inline', null, ['id_user' => $roleUserIds[$otherRole], 'role' => $otherRole], $pdo);
        assertSame(403, $denied['status'], "FileViewController scope {$scope} for {$otherRole} must return 403");
    }
    foreach (['administrator', 'pengadaan'] as $allowedRole) {
        $okGate = FileViewController::authorizeAndResolve($scope, 0, 'inline', null, ['id_user' => $roleUserIds[$allowedRole], 'role' => $allowedRole], $pdo);
        assertSame(404, $okGate['status'], "FileViewController scope {$scope} for {$allowedRole} with id=0 must pass RBAC and return 404");
    }
    assertSame(null, FileViewController::resolveSafePath($scope, '../secret.pdf'), "resolveSafePath({$scope}) must reject traversal");
    assertSame(null, FileViewController::resolveSafePath($scope, 'shell.php'), "resolveSafePath({$scope}) must reject PHP extension");
    $checkedRoutes += 8;
}

$laporanPeriode = dispatchAuditRoute('administrator', $roleUserIds['administrator'], ['page' => 'laporan_arsip', 'tab' => 'periode']);
assertSame(200, $laporanPeriode['status'], "Role administrator GET ?page=laporan_arsip&tab=periode must return 200 (stderr: {$laporanPeriode['stderr']})");
assertNoPhpErrors($laporanPeriode['body'], $laporanPeriode['stderr'], 'Role administrator ?page=laporan_arsip&tab=periode');
assertTrue(!str_contains($laporanPeriode['body'], 'bootstrap.min.css'), 'Role administrator ?page=laporan_arsip&tab=periode must not reference Bootstrap');
assertTrue(
    str_contains($laporanPeriode['body'], 'data-dt-root'),
    'Page ?page=laporan_arsip&tab=periode must include DataTablePro markup (data-dt-root)'
);
$checkedRoutes++;
echo "[PASS] 5. 5-role RBAC, action/API & FileViewController checks passed ({$checkedRoutes} checks, DataTablePro verified)\n";

// =========================================================================
// 6. Public Routes (Landing & Invalid QR Verification)
// =========================================================================
$landing = dispatchAuditRoute(null, 0, []);
assertSame(200, $landing['status'], 'Public GET / (landing) must return 200');
assertNoPhpErrors($landing['body'], $landing['stderr'], 'Public landing');
assertTrue(str_contains($landing['body'], 'tailwind.css'), 'Landing page must load compiled Tailwind CSS');
assertTrue(
    preg_match('/(cdn\.jsdelivr\.net\/npm\/bootstrap|bootstrap\.min\.css|bootstrap\.bundle)/i', $landing['body']) === 0,
    'Landing page must contain zero Bootstrap references'
);

$invalidQr = dispatchAuditRoute(null, 0, ['page' => 'validasi_qr', 'hash' => 'invalid']);
assertSame(404, $invalidQr['status'], 'Public GET ?page=validasi_qr&hash=invalid must return 404');
assertNoPhpErrors($invalidQr['body'], $invalidQr['stderr'], 'Public validasi_qr invalid');
echo "[PASS] 6. Public routes verified (landing 200 + Tailwind, validasi_qr invalid 404)\n";

// =========================================================================
// 7. Word-Canvas Views (cuti if present + all 6 sppd_* with temp row)
// =========================================================================
$cutiId = $pdo->query(
    'SELECT c.id_cuti FROM cuti_permohonan c INNER JOIN pegawai p ON p.id_pegawai = c.id_pegawai ORDER BY c.id_cuti ASC LIMIT 1'
)->fetchColumn();
if ($cutiId !== false) {
    $cutiCanvas = dispatchAuditRoute('kepegawaian', $roleUserIds['kepegawaian'], [
        'page' => 'doc_canvas',
        'doc_type' => 'cuti',
        'ref_id' => (int) $cutiId,
    ]);
    assertSame(200, $cutiCanvas['status'], "doc_canvas cuti (ref_id={$cutiId}) must return 200");
    assertNoPhpErrors($cutiCanvas['body'], $cutiCanvas['stderr'], 'doc_canvas cuti');
    $cutiNote = "cuti (ref_id={$cutiId})";
} else {
    $cutiNote = 'cuti skipped (no row)';
}

$tmpMarker = 'AUDIT_' . bin2hex(random_bytes(3));
$tempSppdId = 0;
$tempSptjmId = 0;
$tempMakId = 0;
$tempSbuId = 0;
$tempPegawaiId = 0;
$tempPejabatId = 0;
$tempRekId = 0;
$tempPengKonId = 0;

try {
    $makId = $pdo->query('SELECT id_mak FROM master_akun_mak ORDER BY id_mak ASC LIMIT 1')->fetchColumn();
    if ($makId === false) {
        $stmt = $pdo->prepare('INSERT INTO master_akun_mak (kode_akun, kode_mak, uraian, tahun_anggaran, pagu_anggaran, is_active) VALUES (?, ?, ?, 2026, 1000000, 1)');
        $stmt->execute(["000.00.{$tmpMarker}", '524111', "Temp {$tmpMarker}"]);
        $tempMakId = (int) $pdo->lastInsertId();
        $makId = $tempMakId;
    }

    $sbuId = $pdo->query('SELECT id_sbu FROM master_sbu ORDER BY id_sbu ASC LIMIT 1')->fetchColumn();
    if ($sbuId === false) {
        $stmt = $pdo->prepare('INSERT INTO master_sbu (tipe_tarif, kategori_kegiatan, nama_tarif, provinsi, kota_tujuan, uang_harian, uang_penginapan, uang_transport, tahun_anggaran, is_active) VALUES (?, ?, ?, ?, ?, 100000, 200000, 50000, 2026, 1)');
        $stmt->execute(['jaldis_kota', 'jaldis_umum', "Temp {$tmpMarker}", 'Sulawesi Tenggara', 'Kendari']);
        $tempSbuId = (int) $pdo->lastInsertId();
        $sbuId = $tempSbuId;
    }

    $pegId = $pdo->query('SELECT id_pegawai FROM pegawai ORDER BY id_pegawai ASC LIMIT 1')->fetchColumn();
    if ($pegId === false) {
        $stmt = $pdo->prepare('INSERT INTO pegawai (nama_lengkap, nip, jabatan) VALUES (?, ?, ?)');
        $stmt->execute(["Pegawai {$tmpMarker}", '199001012020121099', 'Rescuer']);
        $tempPegawaiId = (int) $pdo->lastInsertId();
        $pegId = $tempPegawaiId;
    }

    $pejId = $pdo->query('SELECT id_pejabat FROM pejabat ORDER BY id_pejabat ASC LIMIT 1')->fetchColumn();
    if ($pejId === false) {
        $stmt = $pdo->prepare('INSERT INTO pejabat (nama_lengkap, nip, jabatan, is_active) VALUES (?, ?, ?, ?)');
        $stmt->execute(["Pejabat {$tmpMarker}", '197501012000031099', 'Kepala Kantor', 'yes']);
        $tempPejabatId = (int) $pdo->lastInsertId();
        $pejId = $tempPejabatId;
    }

    $insSppd = $pdo->prepare(
        'INSERT INTO sppd_perjalanan (
            jenis_spd, kategori_kegiatan, nomor_spt, nomor_spd, tgl_spt, dasar_spt,
            maksud_perjalanan, alat_angkutan, tempat_berangkat, tempat_tujuan,
            id_sbu_kota, tgl_berangkat, tgl_kembali, lama_hari, tgl_dikeluarkan,
            id_mak, kode_akun_snapshot, id_pejabat_spt, id_pejabat_ppk, id_pejabat_bendahara,
            total_biaya, status, created_by
        ) VALUES (?, ?, ?, ?, CURDATE(), ?, ?, ?, ?, ?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 DAY), 2, CURDATE(), ?, ?, ?, ?, ?, 850000.00, ?, ?)'
    );
    $insSppd->execute([
        'kolektif', 'jaldis_umum', "SPT-{$tmpMarker}", "SPD-{$tmpMarker}",
        'Audit Dasar SPT', 'Uji Render Word-Canvas E-SPPD', 'Kendaraan Dinas', 'Kendari', 'Kolaka',
        (int) $sbuId, (int) $makId, '524111', (int) $pejId, (int) $pejId, (int) $pejId,
        'draft', $roleUserIds['keuangan'],
    ]);
    $tempSppdId = (int) $pdo->lastInsertId();

    $insPeserta = $pdo->prepare(
        'INSERT INTO sppd_peserta (
            id_sppd, id_pegawai, peran, urutan, nomor_spd_peserta, ikut_biaya,
            id_sbu_tarif, jumlah_hari, jumlah_malam, uang_harian_satuan, uang_harian_total,
            biaya_penginapan, biaya_transport, biaya_lain, total_biaya
        ) VALUES (?, ?, ?, 1, ?, 1, ?, 2, 1, 200000, 400000, 300000, 150000, 0, 850000)'
    );
    $insPeserta->execute([$tempSppdId, (int) $pegId, 'utama', "SPD-P-{$tmpMarker}", (int) $sbuId]);

    $sppdDocTypes = [
        'sppd_spd_kolektif' => [0, 'portrait'],
        'sppd_mandiri' => [0, 'portrait'],
        'sppd_visum' => [0, 'portrait'],
        'sppd_uang_saku' => [0, 'portrait'],
        'sppd_rincian_biaya' => [0, 'landscape'], // Daftar Nominatif (IMG_4828) is A4 Landscape
        'sppd_sptjm' => [0, 'portrait'],
    ];
    foreach ($sppdDocTypes as $docType => [$subId, $expectedOrient]) {
        $needJenis = $docType === 'sppd_mandiri' ? 'mandiri' : 'kolektif';
        $pdo->prepare('UPDATE sppd_perjalanan SET jenis_spd = ? WHERE id_sppd = ?')->execute([$needJenis, $tempSppdId]);
        $res = dispatchAuditRoute('keuangan', $roleUserIds['keuangan'], [
            'page' => 'doc_canvas',
            'doc_type' => $docType,
            'ref_id' => $tempSppdId,
            'sub_id' => $subId,
        ]);
        assertSame(200, $res['status'], "doc_canvas {$docType} must return 200 (stderr: {$res['stderr']})");
        assertNoPhpErrors($res['body'], $res['stderr'], "doc_canvas {$docType}");
        if ($expectedOrient === 'landscape') {
            assertTrue(preg_match('/\bclass="[^"]*\bis-landscape\b/', $res['body']) === 1, "doc_canvas {$docType} (sub_id=0 Nominatif) MUST apply is-landscape class");
            assertTrue(str_contains($res['body'], 'data-pdf-orientation="landscape"'), "doc_canvas {$docType} (sub_id=0 Nominatif) MUST emit data-pdf-orientation=\"landscape\"");
        } else {
            assertTrue(preg_match('/\bclass="[^"]*\bis-landscape\b/', $res['body']) !== 1, "doc_canvas {$docType} must NOT apply is-landscape class");
            assertTrue(!str_contains($res['body'], 'data-pdf-orientation="landscape"'), "doc_canvas {$docType} must NOT contain data-pdf-orientation=\"landscape\"");
        }
    }

    // Verify single-participant Rincian Biaya remains A4 Portrait
    $pesertaAuditId = (int) $pdo->query("SELECT id_peserta FROM sppd_peserta WHERE id_sppd = {$tempSppdId} LIMIT 1")->fetchColumn();
    $rbSingleRes = dispatchAuditRoute('keuangan', $roleUserIds['keuangan'], [
        'page' => 'doc_canvas',
        'doc_type' => 'sppd_rincian_biaya',
        'ref_id' => $tempSppdId,
        'sub_id' => $pesertaAuditId,
    ]);
    assertSame(200, $rbSingleRes['status'], 'doc_canvas sppd_rincian_biaya (single) must return 200');
    assertTrue(preg_match('/\bclass="[^"]*\bis-landscape\b/', $rbSingleRes['body']) !== 1, 'doc_canvas sppd_rincian_biaya (single) must remain Portrait');
    assertTrue(!str_contains($rbSingleRes['body'], 'data-pdf-orientation="landscape"'), 'doc_canvas sppd_rincian_biaya (single) must NOT contain landscape orientation');

    // Verify modal_picker.js contains zero innerHTML and zero native dialogs
    $mpJs = (string) file_get_contents(SARSIP_ROOT . '/assets/js/modal_picker.js');
    assertTrue(!str_contains($mpJs, 'innerHTML'), 'assets/js/modal_picker.js must NOT use innerHTML');
    assertTrue(!preg_match('/\b(?:window\.)?(alert|confirm|prompt)\s*\(/', $mpJs), 'assets/js/modal_picker.js must NOT use native alert/confirm/prompt');

    $cetakLapRes = dispatchAuditRoute('keuangan', $roleUserIds['keuangan'], [
        'page' => 'cetak_laporan_keuangan',
    ]);
    assertSame(200, $cetakLapRes['status'], 'cetak_laporan_keuangan must return 200');
    assertTrue(preg_match('/\bclass="[^"]*\bis-landscape\b/', $cetakLapRes['body']) !== 1, 'cetak_laporan_keuangan must NOT apply is-landscape class');
    assertTrue(!str_contains($cetakLapRes['body'], 'size: A4 landscape'), 'cetak_laporan_keuangan must NOT emit landscape @page');

    // Pengadaan doc_canvas smoke checks (pengadaan_spk & pengadaan_tpl)
    $pengKonId = (int) ($pdo->query('SELECT id_kontrak FROM pengadaan_kontrak WHERE deleted_at IS NULL ORDER BY id_kontrak ASC LIMIT 1')->fetchColumn() ?: 0);
    if ($pengKonId <= 0) {
        $pdo->prepare("INSERT INTO pengadaan_rekanan (nama_perusahaan, nama_direktur) VALUES ('PT. Audit Smoke', 'Direktur Audit')")->execute();
        $tempRekId = (int) $pdo->lastInsertId();
        $pdo->prepare(
            "INSERT INTO pengadaan_kontrak
                (id_rekanan, id_ppk, nama_pekerjaan, kategori_pengadaan, metode_pemilihan, jenis_kontrak,
                 bentuk_kontrak, cara_pembayaran, jumlah_termin, tanggal_kontrak, tgl_mulai, tgl_selesai,
                 waktu_pelaksanaan, nilai_kontrak, dpp, ppn)
             VALUES (?, ?, 'Audit Smoke SPK', 'jasa_lainnya', 'pengadaan_langsung', 'Lumsum',
                     'SPK', 'sekaligus', 1, CURDATE(), CURDATE(), CURDATE(),
                     1, 111000000, 100000000, 11000000)"
        )->execute([$tempRekId, (int) $pejId]);
        $tempPengKonId = (int) $pdo->lastInsertId();
        $pengKonId = $tempPengKonId;
    }
    $pengTplId = (int) ($pdo->query("SELECT id_template FROM pengadaan_template WHERE modul = 'pengadaan' ORDER BY id_template ASC LIMIT 1")->fetchColumn() ?: 0);
    assertTrue($pengKonId > 0, 'Active pengadaan_kontrak fixture must exist for doc_canvas pengadaan_spk smoke check');
    $pengSpkRes = dispatchAuditRoute('pengadaan', $roleUserIds['pengadaan'], [
        'page' => 'doc_canvas',
        'doc_type' => 'pengadaan_spk',
        'ref_id' => $pengKonId,
    ]);
    assertSame(200, $pengSpkRes['status'], "doc_canvas pengadaan_spk (ref_id={$pengKonId}) must return 200");
    assertNoPhpErrors($pengSpkRes['body'], $pengSpkRes['stderr'], 'doc_canvas pengadaan_spk');

    assertTrue($pengTplId > 0, 'pengadaan_template fixture must exist for doc_canvas pengadaan_tpl smoke check');
    $pengTplRes = dispatchAuditRoute('pengadaan', $roleUserIds['pengadaan'], [
        'page' => 'doc_canvas',
        'doc_type' => 'pengadaan_tpl',
        'ref_id' => $pengTplId,
    ]);
    assertSame(200, $pengTplRes['status'], "doc_canvas pengadaan_tpl (ref_id={$pengTplId}) must return 200");
    assertNoPhpErrors($pengTplRes['body'], $pengTplRes['stderr'], 'doc_canvas pengadaan_tpl');
} finally {
    if ($tempPengKonId > 0) {
        $pdo->prepare('DELETE FROM pengadaan_kontrak WHERE id_kontrak = ?')->execute([$tempPengKonId]);
    }
    if ($tempRekId > 0) {
        $pdo->prepare('DELETE FROM pengadaan_rekanan WHERE id_rekanan = ?')->execute([$tempRekId]);
    }
    if ($tempSptjmId > 0) {
        $pdo->prepare('DELETE FROM sppd_sptjm WHERE id_sptjm = ?')->execute([$tempSptjmId]);
    }
    if ($tempSppdId > 0) {
        $pdo->prepare('DELETE FROM sppd_peserta WHERE id_sppd = ?')->execute([$tempSppdId]);
        $pdo->prepare('DELETE FROM sppd_perjalanan WHERE id_sppd = ?')->execute([$tempSppdId]);
    }
    if ($tempPejabatId > 0) {
        $pdo->prepare('DELETE FROM pejabat WHERE id_pejabat = ?')->execute([$tempPejabatId]);
    }
    if ($tempPegawaiId > 0) {
        $pdo->prepare('DELETE FROM pegawai WHERE id_pegawai = ?')->execute([$tempPegawaiId]);
    }
    if ($tempSbuId > 0) {
        $pdo->prepare('DELETE FROM master_sbu WHERE id_sbu = ?')->execute([$tempSbuId]);
    }
    if ($tempMakId > 0) {
        $pdo->prepare('DELETE FROM master_akun_mak WHERE id_mak = ?')->execute([$tempMakId]);
    }
}
echo "[PASS] 7. Word-Canvas smoke checks passed ({$cutiNote} + all 5 sppd_* doc types + pengadaan_spk/pengadaan_tpl + portrait cetak_laporan, temp rows cleaned)\n";

// =========================================================================
// 8. Live Dev Server Check (http://localhost:8081)
// =========================================================================
function fetchHttpStatus(string $url): int
{
    $ctx = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => 5,
            'ignore_errors' => true,
            'follow_location' => 0,
        ],
    ]);
    $body = @file_get_contents($url, false, $ctx);
    if ($body === false && !isset($http_response_header[0])) {
        return 0;
    }
    $statusLine = $http_response_header[0] ?? '';
    if (preg_match('/HTTP\/\S+\s+(\d{3})/', $statusLine, $m) === 1) {
        return (int) $m[1];
    }
    return 0;
}

$liveBase = 'http://localhost:8081';
$liveProc = null;
$livePipes = [];
try {
    if (fetchHttpStatus($liveBase . '/') === 0) {
        $liveBase = 'http://127.0.0.1:18089';
        $cmd = escapeshellarg(PHP_BINARY) . ' -S 127.0.0.1:18089 ' . escapeshellarg(SARSIP_ROOT . '/router.php');
        $liveProc = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $livePipes, SARSIP_ROOT);
        for ($i = 0; $i < 30; $i++) {
            if (fetchHttpStatus($liveBase . '/') > 0) {
                break;
            }
            usleep(100000);
        }
    }
    $liveLanding = fetchHttpStatus($liveBase . '/');
    $liveInvalidQr = fetchHttpStatus($liveBase . '/index.php?page=validasi_qr&hash=invalid');
    assertSame(200, $liveLanding, "Live {$liveBase}/ must return HTTP 200");
    assertSame(404, $liveInvalidQr, "Live {$liveBase}/index.php?page=validasi_qr&hash=invalid must return HTTP 404");
} finally {
    foreach ($livePipes as $p) {
        if (is_resource($p)) {
            fclose($p);
        }
    }
    if (is_resource($liveProc)) {
        proc_terminate($liveProc);
        proc_close($liveProc);
    }
}
echo "[PASS] 8. Live server check passed (http://localhost:8081/ => 200, validasi_qr invalid => 404)\n";

echo "ALL SECURITY AUDIT CHECKS PASSED.\n";
