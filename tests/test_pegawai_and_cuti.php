<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Forbidden');
}

require_once __DIR__ . '/bootstrap.php';

foreach ([
    '/core/Router.php',
    '/helpers/CsrfHelper.php',
    '/helpers/AuthHelper.php',
    '/helpers/NumberingHelper.php',
    '/helpers/DocStyleHelper.php',
    '/models/AppSettingModel.php',
    '/models/PejabatModel.php',
    '/models/DocumentCanvasModel.php',
    '/models/PegawaiModel.php',
    '/models/HariLiburModel.php',
    '/models/CutiModel.php',
    '/services/DocumentCanvasService.php',
    '/services/WordExportService.php',
    '/controllers/PegawaiController.php',
    '/controllers/HariLiburController.php',
    '/controllers/CutiController.php',
] as $rel) {
    $abs = SARSIP_ROOT . $rel;
    if (is_file($abs)) {
        require_once $abs;
    }
}

/**
 * Dispatch an HTTP route in an isolated PHP subprocess (captures HTTP status & body).
 *
 * @param array<string, mixed> $get
 * @param array<string, mixed> $post
 * @return array{status: int, body: string, stderr: string}
 */
function dispatchKepegSubprocess(
    ?string $role,
    int $userId,
    array $get,
    string $method = 'POST',
    array $post = [],
    bool $includeCsrf = true
): array {
    $marker = '__ESAR_TASK8_HTTP_STATUS__:';
    $csrf = bin2hex(random_bytes(32));
    if (strtoupper($method) === 'POST' && $includeCsrf && !array_key_exists('_csrf', $post)) {
        $post['_csrf'] = $csrf;
    }

    $payload = base64_encode(json_encode([
        'root' => SARSIP_ROOT,
        'role' => $role,
        'userId' => $userId,
        'csrf' => $csrf,
        'includeCsrf' => $includeCsrf,
        'get' => $get,
        'post' => $post,
        'method' => strtoupper($method),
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
require_once SARSIP_ROOT . '/helpers/NumberingHelper.php';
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
$_SERVER['REQUEST_METHOD'] = $cfg['method'];
$_SERVER['HTTP_HOST'] = 'sarsip.test';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['HTTP_ACCEPT'] = 'text/html';
$_SESSION = ['_csrf_token' => $cfg['csrf']];

if (!empty($cfg['includeCsrf']) && $cfg['method'] === 'POST') {
    $_SERVER['HTTP_X_CSRF_TOKEN'] = $cfg['csrf'];
}
if ($cfg['role'] !== null) {
    $uidResolved = (int) $cfg['userId'];
    $chkRole = Database::pdo()->prepare('SELECT role FROM users WHERE id_user = ? LIMIT 1');
    $chkRole->execute([$uidResolved]);
    if ((string) ($chkRole->fetchColumn() ?: '') !== (string) $cfg['role']) {
        $findRole = Database::pdo()->prepare('SELECT id_user FROM users WHERE role = ? ORDER BY id_user ASC LIMIT 1');
        $findRole->execute([(string) $cfg['role']]);
        $uidResolved = (int) ($findRole->fetchColumn() ?: $uidResolved);
    }
    $_SESSION['auth_user'] = [
        'id_user' => $uidResolved,
        'username' => 'test_' . $cfg['role'],
        'nama_lengkap' => 'Test ' . $cfg['role'],
        'role' => $cfg['role'],
    ];
}

register_shutdown_function(static function () use ($cfg): void {
    $code = http_response_code();
    echo "\n" . $cfg['marker'] . ($code === false ? 200 : $code);
});

ob_start();
try {
    Router::dispatch();
} finally {
    echo (string) ob_get_clean();
}
PHP;

    $cmd = escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($runner) . ' ' . escapeshellarg($payload);
    $proc = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, SARSIP_ROOT);
    if (!is_resource($proc)) {
        throw new RuntimeException('Failed to spawn subprocess');
    }
    fclose($pipes[0]);
    $stdout = (string) stream_get_contents($pipes[1]);
    $stderr = (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($proc);

    $pos = strrpos($stdout, $marker);
    $status = 0;
    $body = $stdout;
    if ($pos !== false) {
        $status = (int) trim(substr($stdout, $pos + strlen($marker)));
        $body = substr($stdout, 0, $pos);
    }

    return ['status' => $status, 'body' => $body, 'stderr' => $stderr];
}

$tests = [];

$tests['test_pegawai_csv_imports_legacy_6_and_new_11_columns'] = static function (): void {
    assertTrue(class_exists('PegawaiModel'), 'PegawaiModel class must exist');

    $pdo = Database::pdo();
    $model = new PegawaiModel($pdo);
    $tmpDir = sys_get_temp_dir();
    $csv6 = $tmpDir . '/esar_peg6_' . bin2hex(random_bytes(5)) . '.csv';
    $csv11 = $tmpDir . '/esar_peg11_' . bin2hex(random_bytes(5)) . '.csv';
    $tag = 'T8CSV_' . bin2hex(random_bytes(4));
    $nip6 = '199101012020129' . substr(preg_replace('/\D/', '', md5($tag . '6')) ?: '111', 0, 3);
    $nip11 = '199202022021129' . substr(preg_replace('/\D/', '', md5($tag . '11')) ?: '222', 0, 3);

    try {
        // Legacy 6-column CSV with semicolon delimiter
        file_put_contents(
            $csv6,
            "nama_lengkap;nip;jabatan;unit_kerja;tmt_cpns;no_hp\n"
            . "{$tag}_LEGACY;{$nip6};Rescuer Terampil;KPP Kendari;2020-12-01;081200000001\n"
        );
        // New 11-column CSV with comma delimiter
        file_put_contents(
            $csv11,
            "\xEF\xBB\xBFnama_lengkap,nip,jabatan,unit_kerja,tmt_cpns,no_hp,pangkat_golongan,tingkat_biaya,tanggal_lahir,no_rekening,nama_bank\n"
            . "\"{$tag}_NEW\",{$nip11},\"Analis SDM\",KPP Kendari,2021-12-01,081200000002,\"Pengatur Tk. I (II/d)\",B,1992-02-02,1234567890,BRI\n"
        );

        $count6 = $model->importCsv($csv6);
        assertSame(1, (int) ($count6['inserted'] ?? -1), 'Legacy 6-column CSV must import 1 row');

        $count11 = $model->importCsv($csv11);
        assertSame(1, (int) ($count11['inserted'] ?? -1), 'New 11-col CSV must import 1 row');

        $stmt = $pdo->prepare('SELECT * FROM pegawai WHERE nip IN (?, ?)');
        $stmt->execute([$nip6, $nip11]);
        $rows = [];
        foreach ($stmt->fetchAll() as $r) {
            $rows[$r['nip']] = $r;
        }

        assertTrue(isset($rows[$nip6]), 'Legacy imported pegawai must exist in DB');
        assertSame("{$tag}_LEGACY", $rows[$nip6]['nama_lengkap'], 'Legacy nama_lengkap must match');
        assertSame('2020-12-01', $rows[$nip6]['tmt_cpns'], 'Legacy tmt_cpns must match');
        assertSame('C', $rows[$nip6]['tingkat_biaya'], 'Legacy default tingkat_biaya must be C');

        assertTrue(isset($rows[$nip11]), 'New 11-col imported pegawai must exist in DB');
        assertSame('Pengatur Tk. I (II/d)', $rows[$nip11]['pangkat_golongan'], 'pangkat_golongan must match');
        assertSame('B', $rows[$nip11]['tingkat_biaya'], 'tingkat_biaya must match');
        assertSame('1992-02-02', $rows[$nip11]['tanggal_lahir'], 'tanggal_lahir must match');
        assertSame('1234567890', $rows[$nip11]['no_rekening'], 'no_rekening must match');
        assertSame('BRI', $rows[$nip11]['nama_bank'], 'nama_bank must match');
    } finally {
        @unlink($csv6);
        @unlink($csv11);
        $pdo->prepare('DELETE FROM pegawai WHERE nip IN (?, ?)')->execute([$nip6, $nip11]);
    }
};

$tests['test_keuangan_can_only_update_financial_fields_of_pegawai'] = static function (): void {
    assertTrue(class_exists('PegawaiModel'), 'PegawaiModel class must exist');
    assertTrue(class_exists('PegawaiController'), 'PegawaiController class must exist');

    $pdo = Database::pdo();
    $model = new PegawaiModel($pdo);
    $pegId = 0;

    try {
        $pegId = $model->create([
            'nama_lengkap' => 'PEG_ASLI_TASK8',
            'nip' => '199303032022121099',
            'jabatan' => 'Jabatan Asli',
            'unit_kerja' => 'Unit Asli',
            'tmt_cpns' => '2022-12-01',
            'no_hp' => '0811111111',
            'pangkat_golongan' => 'Pengatur (II/c)',
            'tingkat_biaya' => 'C',
            'tanggal_lahir' => '1993-03-03',
            'no_rekening' => '00001111',
            'nama_bank' => 'BNI',
        ]);

        // Direct model test: updateFinancialFields must ignore non-financial columns
        $model->updateFinancialFields($pegId, [
            'nama_lengkap' => 'HACKED_NAME',
            'nip' => '999999999999999999',
            'jabatan' => 'HACKED_JABATAN',
            'pangkat_golongan' => 'Penata Muda (III/a)',
            'tingkat_biaya' => 'B',
            'tanggal_lahir' => '1993-03-04',
            'no_rekening' => '88889999',
            'nama_bank' => 'Mandiri',
        ]);
        $row = $model->find($pegId);
        assertTrue(is_array($row), 'Pegawai must exist after updateFinancialFields');
        assertSame('PEG_ASLI_TASK8', $row['nama_lengkap'], 'nama_lengkap must NOT change');
        assertSame('199303032022121099', $row['nip'], 'nip must NOT change');
        assertSame('Jabatan Asli', $row['jabatan'], 'jabatan must NOT change');
        assertSame('Penata Muda (III/a)', $row['pangkat_golongan'], 'pangkat_golongan must update');
        assertSame('B', $row['tingkat_biaya'], 'tingkat_biaya must update');
        assertSame('1993-03-04', $row['tanggal_lahir'], 'tanggal_lahir must update');
        assertSame('88889999', $row['no_rekening'], 'no_rekening must update');
        assertSame('Mandiri', $row['nama_bank'], 'nama_bank must update');

        // HTTP RBAC: keuangan updating via pegawai_update updates ONLY financial fields
        $updRes = dispatchKepegSubprocess('keuangan', 3, ['action' => 'pegawai_update'], 'POST', [
            'id_pegawai' => $pegId,
            'nama_lengkap' => 'SPOOFED_VIA_HTTP',
            'nip' => '000000000000000000',
            'jabatan' => 'SPOOFED_JABATAN',
            'pangkat_golongan' => 'Penata (III/c)',
            'tingkat_biaya' => 'A',
            'tanggal_lahir' => '1993-03-05',
            'no_rekening' => '77776666',
            'nama_bank' => 'BSI',
        ]);
        assertTrue(in_array($updRes['status'], [200, 302], true), 'keuangan update must succeed (200/302), got: ' . $updRes['status']);
        $afterHttp = $model->find($pegId);
        assertSame('PEG_ASLI_TASK8', $afterHttp['nama_lengkap'], 'HTTP keuangan update must NOT change nama_lengkap');
        assertSame('199303032022121099', $afterHttp['nip'], 'HTTP keuangan update must NOT change nip');
        assertSame('77776666', $afterHttp['no_rekening'], 'HTTP keuangan update must update no_rekening');
        assertSame('Penata (III/c)', $afterHttp['pangkat_golongan'], 'HTTP keuangan update must update pangkat_golongan');

        // HTTP RBAC: keuangan create/delete/import -> 403
        $createForb = dispatchKepegSubprocess('keuangan', 3, ['action' => 'pegawai_store'], 'POST', ['nama_lengkap' => 'X']);
        assertSame(403, $createForb['status'], 'keuangan pegawai_store must return 403');
        $delForb = dispatchKepegSubprocess('keuangan', 3, ['action' => 'pegawai_delete'], 'POST', ['id_pegawai' => $pegId]);
        assertSame(403, $delForb['status'], 'keuangan pegawai_delete must return 403');
        $impForb = dispatchKepegSubprocess('keuangan', 3, ['action' => 'pegawai_import'], 'POST', []);
        assertSame(403, $impForb['status'], 'keuangan pegawai_import must return 403');

        // HTTP RBAC: admin on data_pegawai & riwayat_cuti -> 403
        $adminPegForb = dispatchKepegSubprocess('admin', 4, ['page' => 'data_pegawai'], 'GET');
        assertSame(403, $adminPegForb['status'], 'admin data_pegawai must return 403');
        $adminCutiForb = dispatchKepegSubprocess('admin', 4, ['page' => 'riwayat_cuti'], 'GET');
        assertSame(403, $adminCutiForb['status'], 'admin riwayat_cuti must return 403');
        $keuCutiForb = dispatchKepegSubprocess('keuangan', 3, ['page' => 'riwayat_cuti'], 'GET');
        assertSame(403, $keuCutiForb['status'], 'keuangan riwayat_cuti must return 403');
    } finally {
        if ($pegId > 0) {
            $model->delete($pegId);
        }
    }
};

$tests['test_cuti_approve_without_pdf_and_deduct_n2_n1_n'] = static function (): void {
    assertTrue(class_exists('CutiModel'), 'CutiModel class must exist');
    assertTrue(class_exists('HariLiburModel'), 'HariLiburModel class must exist');

    $pdo = Database::pdo();
    $pegModel = new PegawaiModel($pdo);
    $cutiModel = new CutiModel($pdo);
    $pegId = 0;
    $cutiId = 0;
    $year = 2097;

    try {
        $pegId = $pegModel->create([
            'nama_lengkap' => 'TEST_APPROVE_TASK8',
            'nip' => '199404042020121088',
            'jabatan' => 'Rescuer',
            'unit_kerja' => 'KPP Kendari',
            'tmt_cpns' => '2020-12-01',
        ]);
        $pdo->prepare('INSERT INTO cuti_saldo (id_pegawai, periode_tahun, sisa_n2, sisa_n1, sisa_n) VALUES (?, ?, 2, 3, 12)')
            ->execute([$pegId, $year]);

        // 2097-06-03 (Mon) to 2097-06-10 (Mon) = 6 working days (Sat 8 & Sun 9 excluded)
        $cutiId = $cutiModel->create([
            'id_pegawai' => $pegId,
            'id_jenis' => 1, // Cuti Tahunan (kuota_default=12)
            'tgl_pengajuan' => '2097-06-01 09:00:00',
            'tgl_mulai' => '2097-06-03',
            'tgl_selesai' => '2097-06-10',
            'alasan' => 'Cuti tahunan uji tanpa PDF',
            'alamat_selama_cuti' => 'Kendari',
        ]);
        $created = $cutiModel->find($cutiId);
        assertSame('pending', $created['status'], 'New cuti must start as pending');
        assertSame(6, (int) $created['total_hari'], 'Working days Mon 3..Mon 10 June 2097 must be 6');

        // Approve WITHOUT PDF
        $ok = $cutiModel->approve($cutiId, null, 1);
        assertSame(true, $ok, 'approve() without PDF must succeed');

        $approved = $cutiModel->find($cutiId);
        assertSame('approved', $approved['status'], 'Status must become approved');
        assertTrue($approved['file_bukti'] === null || $approved['file_bukti'] === '', 'file_bukti must remain empty/null');

        // Verify N-2=2 -> 0, N-1=3 -> 0, N=12 -> 11
        $saldo = $pdo->prepare('SELECT sisa_n2, sisa_n1, sisa_n FROM cuti_saldo WHERE id_pegawai = ? AND periode_tahun = ?');
        $saldo->execute([$pegId, $year]);
        $sRow = $saldo->fetch();
        assertSame(0, (int) $sRow['sisa_n2'], 'sisa_n2 must be deducted from 2 to 0');
        assertSame(0, (int) $sRow['sisa_n1'], 'sisa_n1 must be deducted from 3 to 0');
        assertSame(11, (int) $sRow['sisa_n'], 'sisa_n must be deducted from 12 to 11');

        // Approved row update must be locked
        $locked = false;
        try {
            $cutiModel->update($cutiId, ['alasan' => 'Coba ubah approved']);
        } catch (RuntimeException) {
            $locked = true;
        }
        assertTrue($locked, 'Updating an approved cuti row must be blocked');
    } finally {
        if ($cutiId > 0) {
            $pdo->prepare('DELETE FROM cuti_permohonan WHERE id_cuti = ?')->execute([$cutiId]);
        }
        if ($pegId > 0) {
            $pdo->prepare('DELETE FROM cuti_saldo WHERE id_pegawai = ? AND periode_tahun = ?')->execute([$pegId, $year]);
            $pegModel->delete($pegId);
        }
    }
};

$tests['test_cuti_delete_rejects_and_refunds_if_approved'] = static function (): void {
    $pdo = Database::pdo();
    $pegModel = new PegawaiModel($pdo);
    $cutiModel = new CutiModel($pdo);
    $pegId = 0;
    $pendingId = 0;
    $approvedId = 0;
    $year = 2097;

    try {
        $pegId = $pegModel->create([
            'nama_lengkap' => 'TEST_DELETE_REFUND_TASK8',
            'nip' => '199505052020121077',
            'jabatan' => 'Rescuer',
            'unit_kerja' => 'KPP Kendari',
            'tmt_cpns' => '2020-12-01',
        ]);
        $pdo->prepare('INSERT INTO cuti_saldo (id_pegawai, periode_tahun, sisa_n2, sisa_n1, sisa_n) VALUES (?, ?, 2, 3, 12)')
            ->execute([$pegId, $year]);

        // 1. Delete pending -> total saldo stays 17
        $pendingId = $cutiModel->create([
            'id_pegawai' => $pegId,
            'id_jenis' => 1,
            'tgl_pengajuan' => '2097-07-01 09:00:00',
            'tgl_mulai' => '2097-07-01',
            'tgl_selesai' => '2097-07-03',
            'alasan' => 'Ditolak (hapus pending)',
        ]);
        assertSame(true, $cutiModel->delete($pendingId), 'Deleting pending cuti must return true');
        assertSame(null, $cutiModel->find($pendingId), 'Pending cuti must be deleted');
        $pendingId = 0;

        $q = $pdo->prepare('SELECT sisa_n2 + sisa_n1 + sisa_n AS total FROM cuti_saldo WHERE id_pegawai = ? AND periode_tahun = ?');
        $q->execute([$pegId, $year]);
        assertSame(17, (int) $q->fetchColumn(), 'Deleting pending cuti must NOT change saldo (stays 17)');

        // 2. Approve 6 days (total becomes 11), then delete -> refunded back to 17
        $approvedId = $cutiModel->create([
            'id_pegawai' => $pegId,
            'id_jenis' => 1,
            'tgl_pengajuan' => '2097-07-02 09:00:00',
            'tgl_mulai' => '2097-07-01',
            'tgl_selesai' => '2097-07-08',
            'alasan' => 'Approved lalu dihapus',
        ]);
        $cutiModel->approve($approvedId, null, 1);
        $q->execute([$pegId, $year]);
        assertSame(11, (int) $q->fetchColumn(), 'After approving 6 days total saldo must be 11');

        assertSame(true, $cutiModel->delete($approvedId), 'Deleting approved cuti must return true');
        assertSame(null, $cutiModel->find($approvedId), 'Approved cuti must be deleted');
        $approvedId = 0;

        $q->execute([$pegId, $year]);
        assertSame(17, (int) $q->fetchColumn(), 'Deleting approved 6-day cuti must refund total saldo back to 17');
    } finally {
        if ($pendingId > 0) {
            $pdo->prepare('DELETE FROM cuti_permohonan WHERE id_cuti = ?')->execute([$pendingId]);
        }
        if ($approvedId > 0) {
            $pdo->prepare('DELETE FROM cuti_permohonan WHERE id_cuti = ?')->execute([$approvedId]);
        }
        if ($pegId > 0) {
            $pdo->prepare('DELETE FROM cuti_saldo WHERE id_pegawai = ? AND periode_tahun = ?')->execute([$pegId, $year]);
            $pegModel->delete($pegId);
        }
    }
};

$tests['test_cuti_auto_number_and_manual_override'] = static function (): void {
    $pdo = Database::pdo();
    $pegModel = new PegawaiModel($pdo);
    $cutiModel = new CutiModel($pdo);
    $pegId = 0;
    $autoId = 0;
    $manualId = 0;

    try {
        $pegId = $pegModel->create([
            'nama_lengkap' => 'TEST_NUMBERING_TASK8',
            'nip' => '199606062020121066',
            'jabatan' => 'Rescuer',
            'unit_kerja' => 'KPP Kendari',
            'tmt_cpns' => '2020-12-01',
        ]);

        // Use clean future year 2099 so live DB rows never collide
        $preview = $cutiModel->previewNextNomor('2099-03-10');
        assertSame(1, (int) ($preview['nomor_urut'] ?? 0), 'Clean year 2099 must start at nomor_urut=1');
        assertTrue(
            preg_match('#^001/KP\.06/III/[A-Z0-9_-]+-2099$#', (string) ($preview['nomor_surat'] ?? '')) === 1,
            'previewNextNomor() must match {URUT3}/KP.06/{BULAN}/{UNIT}-{TAHUN}, got: ' . ($preview['nomor_surat'] ?? '')
        );

        // Create with auto-generated number (omit nomor_surat)
        $autoId = $cutiModel->create([
            'id_pegawai' => $pegId,
            'id_jenis' => 2, // non-kuota
            'tgl_pengajuan' => '2099-03-10 08:00:00',
            'tgl_mulai' => '2099-03-16',
            'tgl_selesai' => '2099-03-17',
            'alasan' => 'Auto nomor test',
        ]);
        $autoRow = $cutiModel->find($autoId);
        assertSame(1, (int) $autoRow['nomor_urut'], 'Auto row must store nomor_urut=1');
        assertSame($preview['nomor_surat'], $autoRow['nomor_surat'], 'Auto row must store previewed nomor_surat');

        // Next auto preview increments to 002
        $preview2 = $cutiModel->previewNextNomor('2099-04-01');
        assertSame(2, (int) $preview2['nomor_urut'], 'Second preview in 2099 must be 2');
        assertTrue(str_starts_with((string) $preview2['nomor_surat'], '002/KP.06/IV/'), 'Second preview must use 002 and IV');

        // Untouched stale prefill (nomor_manual=0, date changed or race lost) must re-generate atomic sequential number
        $stalePrefill = '001/KP.06/III/SARKDI-2099';
        $autoId2 = $cutiModel->create([
            'id_pegawai' => $pegId,
            'id_jenis' => 2,
            'tgl_pengajuan' => '2099-05-01 08:00:00',
            'tgl_mulai' => '2099-05-04',
            'tgl_selesai' => '2099-05-05',
            'alasan' => 'Untouched stale prefill test',
            'nomor_surat' => $stalePrefill,
            'preview_nomor_surat' => $stalePrefill,
            'nomor_manual' => '0',
        ]);
        $autoRow2 = $cutiModel->find($autoId2);
        assertSame(2, (int) $autoRow2['nomor_urut'], 'Untouched stale prefill must assign fresh nomor_urut=2');
        assertTrue(str_starts_with((string) $autoRow2['nomor_surat'], '002/KP.06/V/'), 'Untouched stale prefill must use submitted month V and 002, got: ' . $autoRow2['nomor_surat']);

        // Create with manual custom override
        $customNo = '099/KP.06/XII/SARKDI-2099';
        $manualId = $cutiModel->create([
            'id_pegawai' => $pegId,
            'id_jenis' => 2,
            'tgl_pengajuan' => '2099-12-01 08:00:00',
            'tgl_mulai' => '2099-12-07',
            'tgl_selesai' => '2099-12-08',
            'alasan' => 'Manual nomor override test',
            'nomor_surat' => $customNo,
            'preview_nomor_surat' => '003/KP.06/XII/SARKDI-2099',
            'nomor_manual' => '1',
        ]);
        $manualRow = $cutiModel->find($manualId);
        assertSame($customNo, $manualRow['nomor_surat'], 'Manual nomor_surat must be stored verbatim');
        assertSame(null, $manualRow['nomor_urut'], 'Manual nomor_surat must leave nomor_urut null');
    } finally {
        if ($autoId > 0) {
            $pdo->prepare('DELETE FROM cuti_permohonan WHERE id_cuti = ?')->execute([$autoId]);
        }
        if (isset($autoId2) && $autoId2 > 0) {
            $pdo->prepare('DELETE FROM cuti_permohonan WHERE id_cuti = ?')->execute([$autoId2]);
        }
        if ($manualId > 0) {
            $pdo->prepare('DELETE FROM cuti_permohonan WHERE id_cuti = ?')->execute([$manualId]);
        }
        if ($pegId > 0) {
            $pdo->prepare('DELETE FROM cuti_saldo WHERE id_pegawai = ? AND periode_tahun = 2099')->execute([$pegId]);
            $pegModel->delete($pegId);
        }
    }
};

$tests['test_doc_cuti_renders_via_word_canvas_and_exports_docx'] = static function (): void {
    $pdo = Database::pdo();
    $pegModel = new PegawaiModel($pdo);
    $cutiModel = new CutiModel($pdo);
    $draftModel = new DocumentCanvasModel($pdo);
    $pegId = 0;
    $cutiId = 0;
    $outDocx = sys_get_temp_dir() . '/esar_cuti_docx_' . bin2hex(random_bytes(5)) . '.docx';

    try {
        $pegId = $pegModel->create([
            'nama_lengkap' => 'BUDI WORD CANVAS',
            'nip' => '199707072020121055',
            'jabatan' => 'Pranata Komputer',
            'unit_kerja' => 'KPP Kendari',
            'tmt_cpns' => '2020-12-01',
            'no_hp' => '085299998888',
            'pangkat_golongan' => 'Pengatur Tk. I (II/d)',
            'tingkat_biaya' => 'C',
        ]);
        $customNo = '077/KP.06/VIII/SARKDI-2098';
        $cutiId = $cutiModel->create([
            'id_pegawai' => $pegId,
            'id_jenis' => 1,
            'tgl_pengajuan' => '2098-08-01 09:00:00',
            'tgl_mulai' => '2098-08-04',
            'tgl_selesai' => '2098-08-05',
            'alasan' => 'Alasan cuti asli DB',
            'alamat_selama_cuti' => 'Jl. Haluoleo Kendari',
            'nomor_surat' => $customNo,
        ]);

        // Resolve via DocumentCanvasService directly (built-in 'cuti' handler)
        DocumentCanvasService::resetHandlers();
        $doc = DocumentCanvasService::resolve('cuti', $cutiId, 0, $pdo);
        assertSame('cuti', $doc['doc_type'], 'doc_type must be cuti');
        assertSame('SIC. ' . $customNo, $doc['fields']['nomor_dokumen'] ?? null, 'nomor_dokumen must have SIC. prefix');
        assertSame('BUDI WORD CANVAS', $doc['fields']['pegawai_nama'] ?? null, 'pegawai_nama field must be populated');

        // Render shared Word-Canvas editor containing doc_cuti partial
        ob_start();
        require SARSIP_ROOT . '/views/components/doc_canvas_editor.php';
        $html = (string) ob_get_clean();
        assertTrue(str_contains($html, 'data-field-key="nomor_dokumen"'), 'doc_cuti must contain data-field-key="nomor_dokumen"');
        assertTrue(str_contains($html, 'data-field-key="pegawai_nama"'), 'doc_cuti must contain data-field-key="pegawai_nama"');
        assertTrue(str_contains($html, 'data-style-key="alasan"'), 'doc_cuti must contain data-style-key="alasan"');
        assertTrue(str_contains($html, 'SIC. ' . $customNo), 'Rendered canvas must display SIC. {nomor_surat}');
        assertTrue(str_contains($html, 'VIII. KEPUTUSAN PEJABAT'), 'Rendered canvas must include Block VIII');
        assertTrue(str_contains($html, 'BASARNAS'), 'Rendered doc_cuti must contain pure KOP BASARNAS');
        assertTrue(str_contains($html, 'BADAN NASIONAL PENCARIAN DAN PERTOLONGAN'), 'Rendered doc_cuti must contain official KOP line 1');
        assertTrue(str_contains($html, 'KANTOR PENCARIAN DAN PERTOLONGAN'), 'Rendered doc_cuti must contain official KOP line 2');
        assertTrue(str_contains($html, 'KENDARI'), 'Rendered doc_cuti must contain official KOP line 3');
        assertTrue(str_contains($html, 'Emergency Fax'), 'Rendered doc_cuti must contain Emergency Fax');
        $sheetPos = strpos($html, '<article class="doc-canvas-sheet"');
        assertTrue($sheetPos !== false, 'Rendered doc_cuti must contain article.doc-canvas-sheet');
        $sheetEnd = strpos($html, '</article>', (int) $sheetPos);
        $sheetHtml = $sheetEnd !== false ? substr($html, (int) $sheetPos, $sheetEnd - (int) $sheetPos + 10) : substr($html, (int) $sheetPos);
        assertTrue(!str_contains($sheetHtml, 'type=kop'), 'Rendered doc_cuti must not use raster type=kop image');
        assertTrue(!str_contains($sheetHtml, 'bg-slate-100'), 'Rendered doc_cuti must have zero table fills');

        // Save overrides (text + checkbox/decision cells) and verify WordExportService emits all of them
        $overrideText = 'ALASAN_OVERRIDE_WORD_TASK8';
        $draftModel->save('cuti', $cutiId, 0, [
            'alasan' => $overrideText,
            'jenis_centang_2' => 'CHK_J2_OVR',
            'atasan_opt_1' => 'ATASAN_OK_OVR',
            'pejabat_opt_2' => 'PEJABAT_CHG_OVR',
        ], ['global' => ['fontFamily' => 'Times New Roman', 'fontSizePt' => 10.5]], (string) $doc['source_hash'], 0, 1);
        $docUpdated = DocumentCanvasService::resolve('cuti', $cutiId, 0, $pdo);

        WordExportService::resetBuilders();
        WordExportService::exportDocx($docUpdated, $outDocx);
        assertTrue(is_file($outDocx) && filesize($outDocx) > 0, '.docx must exist and be non-empty');

        $zip = new ZipArchive();
        assertSame(true, $zip->open($outDocx) === true, '.docx must be a valid ZIP archive');
        $xml = (string) $zip->getFromName('word/document.xml');
        $hasMediaImage = false;
        for ($zi = 0; $zi < $zip->numFiles; $zi++) {
            $entryName = (string) $zip->getNameIndex($zi);
            if (str_starts_with($entryName, 'word/media/')) {
                $hasMediaImage = true;
                break;
            }
        }
        $zip->close();
        assertTrue($hasMediaImage, 'cuti.docx must embed Basarnas logo in word/media/');
        assertTrue(str_contains($xml, 'Helvetica Rounded'), 'cuti.docx must use Helvetica Rounded for BASARNAS');
        assertTrue(str_contains($xml, 'C00000'), 'cuti.docx must use C00000 red color for BASARNAS');
        assertTrue(str_contains($xml, 'BASARNAS'), 'cuti.docx must contain BASARNAS');
        assertTrue(str_contains($xml, 'w:val="double"'), 'cuti.docx must contain double bottom border rule');
        assertTrue(str_contains($xml, '✓'), 'cuti.docx must use ✓ checkmark (K3-L09)');
        assertTrue(!str_contains($xml, 'w:fill="F1F5F9"'), 'cuti.docx must have zero F1F5F9 fills');
        assertTrue(str_contains($xml, 'SIC. ' . $customNo), '.docx must include SIC. nomor_surat');
        assertTrue(str_contains($xml, $overrideText), '.docx must include saved Word-Canvas override text');
        assertTrue(str_contains($xml, 'CHK_J2_OVR'), '.docx must include jenis_centang_2 override');
        assertTrue(str_contains($xml, 'ATASAN_OK_OVR'), '.docx must include atasan_opt_1 override');
        assertTrue(str_contains($xml, 'PEJABAT_CHG_OVR'), '.docx must include pejabat_opt_2 override');
        assertTrue(str_contains($xml, 'BUDI WORD CANVAS'), '.docx must include employee name');
    } finally {
        DocumentCanvasService::resetHandlers();
        WordExportService::resetBuilders();
        if (is_file($outDocx)) {
            @unlink($outDocx);
        }
        if ($cutiId > 0) {
            $draftModel->reset('cuti', $cutiId, 0);
            $pdo->prepare('DELETE FROM cuti_permohonan WHERE id_cuti = ?')->execute([$cutiId]);
        }
        if ($pegId > 0) {
            $pdo->prepare('DELETE FROM cuti_saldo WHERE id_pegawai = ? AND periode_tahun = 2098')->execute([$pegId]);
            $pegModel->delete($pegId);
        }
    }
};

$tests['test_pegawai_delete_safe_preserves_saldo_when_referenced'] = static function (): void {
    $pdo = Database::pdo();
    $pegModel = new PegawaiModel($pdo);
    $cutiModel = new CutiModel($pdo);
    $pegId = 0;
    $cutiId = 0;
    $year = 2096;

    try {
        $pegId = $pegModel->create([
            'nama_lengkap' => 'TEST_ATOMIC_DEL_TASK8',
            'nip' => '199808082020121044',
            'jabatan' => 'Rescuer',
            'unit_kerja' => 'KPP Kendari',
        ]);
        $pdo->prepare('INSERT INTO cuti_saldo (id_pegawai, periode_tahun, sisa_n2, sisa_n1, sisa_n) VALUES (?, ?, 1, 2, 10)')
            ->execute([$pegId, $year]);
        $cutiId = $cutiModel->create([
            'id_pegawai' => $pegId,
            'id_jenis' => 2,
            'tgl_pengajuan' => '2096-02-03 08:00:00',
            'tgl_mulai' => '2096-02-06',
            'tgl_selesai' => '2096-02-07',
            'alasan' => 'Reference guard test',
        ]);

        assertSame('referenced', $pegModel->deleteSafe($pegId), 'Referenced pegawai must not be deleted');
        assertTrue($pegModel->find($pegId) !== null, 'Referenced pegawai must remain in DB');
        $saldoCnt = $pdo->prepare('SELECT COUNT(*) FROM cuti_saldo WHERE id_pegawai = ? AND periode_tahun = ?');
        $saldoCnt->execute([$pegId, $year]);
        assertSame(1, (int) $saldoCnt->fetchColumn(), 'cuti_saldo must remain intact when deleteSafe rejects');

        // Removing reference allows atomic deletion of pegawai + saldo
        $cutiModel->delete($cutiId);
        $cutiId = 0;
        assertSame('deleted', $pegModel->deleteSafe($pegId), 'Unreferenced pegawai must be deleted atomically');
        assertSame(null, $pegModel->find($pegId), 'Deleted pegawai must not exist');
        $saldoCnt->execute([$pegId, $year]);
        assertSame(0, (int) $saldoCnt->fetchColumn(), 'cuti_saldo must be cleaned up inside atomic delete');
        $pegId = 0;
    } finally {
        if ($cutiId > 0) {
            $pdo->prepare('DELETE FROM cuti_permohonan WHERE id_cuti = ?')->execute([$cutiId]);
        }
        if ($pegId > 0) {
            $pdo->prepare('DELETE FROM cuti_saldo WHERE id_pegawai = ? AND periode_tahun = ?')->execute([$pegId, $year]);
            $pegModel->delete($pegId);
        }
    }
};

$tests['test_rekap_saldo_matches_read_saldo_rollover'] = static function (): void {
    $pdo = Database::pdo();
    $pegModel = new PegawaiModel($pdo);
    $cutiModel = new CutiModel($pdo);
    $pegId = 0;
    $baseYear = 2095;
    $nextYear = 2096;

    try {
        $pegId = $pegModel->create([
            'nama_lengkap' => 'TEST_ROLLOVER_TASK8',
            'nip' => '199909092020121033',
            'jabatan' => 'Rescuer',
            'unit_kerja' => 'KPP Kendari',
        ]);
        // Exceeds cap of 6 on both N and N-1 to verify capping parity
        $pdo->prepare('INSERT INTO cuti_saldo (id_pegawai, periode_tahun, sisa_n2, sisa_n1, sisa_n) VALUES (?, ?, 4, 9, 10)')
            ->execute([$pegId, $baseYear]);

        $expected = $cutiModel->readSaldo($pegId, $nextYear);
        assertSame(6, $expected['sisa_n2'], 'readSaldo rollover sisa_n2 must cap prev sisa_n1 (9) to 6');
        assertSame(6, $expected['sisa_n1'], 'readSaldo rollover sisa_n1 must cap prev sisa_n (10) to 6');
        assertSame(12, $expected['sisa_n'], 'readSaldo rollover sisa_n must be 12');

        $rekapRows = $cutiModel->rekapSaldo($nextYear);
        $found = null;
        foreach ($rekapRows as $r) {
            if ((int) $r['id_pegawai'] === $pegId) {
                $found = $r;
                break;
            }
        }
        assertTrue(is_array($found), 'Pegawai must appear in rekapSaldo');
        assertSame($expected['sisa_n2'], (int) $found['sisa_n2'], 'rekapSaldo sisa_n2 must match readSaldo rollover');
        assertSame($expected['sisa_n1'], (int) $found['sisa_n1'], 'rekapSaldo sisa_n1 must match readSaldo rollover');
        assertSame($expected['sisa_n'], (int) $found['sisa_n'], 'rekapSaldo sisa_n must match readSaldo rollover');
        assertSame(24, (int) $found['total_sisa'], 'rekapSaldo total_sisa must equal 6 + 6 + 12 = 24');
    } finally {
        if ($pegId > 0) {
            $pdo->prepare('DELETE FROM cuti_saldo WHERE id_pegawai = ? AND periode_tahun IN (?, ?)')->execute([$pegId, $baseYear, $nextYear]);
            $pegModel->delete($pegId);
        }
    }
};

$tests['test_cuti_dashboard_summary_matches_riwayat_and_fk_blocks_orphans'] = static function (): void {
    $pdo = Database::pdo();
    $pegModel = new PegawaiModel($pdo);
    $cutiModel = new CutiModel($pdo);
    $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
    $year = (int) (new DateTimeImmutable('now', $tz))->format('Y');
    $pegId = 0;
    $cutiId = 0;

    try {
        $baseSummary = $cutiModel->dashboardSummary($year);
        $baseApproved = $cutiModel->all(['tahun' => $year, 'status' => CutiModel::STATUS_APPROVED]);
        assertSame(count($baseApproved), (int) $baseSummary['cuti_approved_tahun'], 'Baseline cuti_approved_tahun must match CutiModel::all() approved count');
        assertSame((int) $baseSummary['cuti_approved_tahun'], array_sum($baseSummary['monthly_totals']), 'Baseline monthly_totals sum must equal cuti_approved_tahun');

        $pegId = $pegModel->create([
            'nama_lengkap' => 'TEST_DASH_PARITY_CUTI',
            'nip' => '199808082020121044',
            'jabatan' => 'Rescuer',
            'unit_kerja' => 'KPP Kendari',
        ]);

        // Pick a non-holiday weekday in $year
        $libur = (new HariLiburModel($pdo))->allDates();
        $workDate = null;
        $cursor = new DateTimeImmutable(sprintf('%04d-06-01', $year), $tz);
        for ($i = 0; $i < 60; $i++) {
            $d = $cursor->modify("+{$i} days");
            $ymd = $d->format('Y-m-d');
            if ((int) $d->format('N') <= 5 && !in_array($ymd, $libur, true)) {
                $workDate = $ymd;
                break;
            }
        }
        assertTrue($workDate !== null, 'Must find a non-holiday weekday for parity test');

        $cutiId = $cutiModel->create([
            'id_pegawai' => $pegId,
            'id_jenis' => 1,
            'tgl_pengajuan' => $workDate,
            'tgl_mulai' => $workDate,
            'tgl_selesai' => $workDate,
            'alasan' => 'Uji konsistensi dashboard dan riwayat cuti',
            'alamat_selama_cuti' => 'Kendari',
        ]);

        $pendingSummary = $cutiModel->dashboardSummary($year);
        assertSame((int) $baseSummary['cuti_pending'] + 1, (int) $pendingSummary['cuti_pending'], 'Pending count must increment by 1');
        assertSame((int) $baseSummary['cuti_approved_tahun'], (int) $pendingSummary['cuti_approved_tahun'], 'Approved count must stay unchanged while pending');

        $cutiModel->approve($cutiId, null, 1);

        $apvSummary = $cutiModel->dashboardSummary($year);
        $apvRows = $cutiModel->all(['tahun' => $year, 'status' => CutiModel::STATUS_APPROVED]);
        assertSame((int) $baseSummary['cuti_approved_tahun'] + 1, (int) $apvSummary['cuti_approved_tahun'], 'Approved count must increment by 1 after approval');
        assertSame(count($apvRows), (int) $apvSummary['cuti_approved_tahun'], 'Post-approval cuti_approved_tahun must match CutiModel::all()');
        assertSame((int) $apvSummary['cuti_approved_tahun'], array_sum($apvSummary['monthly_totals']), 'Post-approval monthly_totals sum must equal cuti_approved_tahun');

        // Direct delete on pegawai must be blocked by fk_cuti_permohonan_pegawai (ON DELETE RESTRICT)
        $blocked = false;
        try {
            $pegModel->delete($pegId);
        } catch (PDOException) {
            $blocked = true;
        }
        assertTrue($blocked, 'Direct PegawaiModel::delete() must be blocked by FK fk_cuti_permohonan_pegawai while cuti_permohonan exists');
    } finally {
        if ($cutiId > 0) {
            $pdo->prepare('DELETE FROM cuti_permohonan WHERE id_cuti = ?')->execute([$cutiId]);
        }
        if ($pegId > 0) {
            $pdo->prepare('DELETE FROM cuti_saldo WHERE id_pegawai = ?')->execute([$pegId]);
            $pegModel->delete($pegId);
        }
    }
};

$tests['test_cuti_ensure_saldo_forupdate_idempotent_no_gap_lock'] = static function (): void {
    $pdo = Database::pdo();
    $model = new CutiModel($pdo);
    $pegId = (int) ($pdo->query('SELECT id_pegawai FROM pegawai ORDER BY id_pegawai ASC LIMIT 1')->fetchColumn() ?: 0);
    assertTrue($pegId > 0, 'Fixture pegawai required');
    $pdo->prepare('DELETE FROM cuti_saldo WHERE id_pegawai = ? AND periode_tahun = ?')->execute([$pegId, 2095]);
    try {
        $pdo->beginTransaction();
        $f1 = $model->ensureSaldo($pegId, 2095, true);
        $pdo->commit();
        $pdo->beginTransaction();
        $f2 = $model->ensureSaldo($pegId, 2095, true);
        $pdo->commit();
        assertSame($f1['id_saldo'], $f2['id_saldo'], 'ensureSaldo(forUpdate) must be idempotent (single row)');
        assertSame($f1['sisa_n'], $f2['sisa_n'], 'ensureSaldo(forUpdate) must preserve saldo values');
        $cnt = (int) $pdo->query("SELECT COUNT(*) FROM cuti_saldo WHERE id_pegawai = {$pegId} AND periode_tahun = 2095")->fetchColumn();
        assertSame(1, $cnt, 'ensureSaldo must never create duplicate saldo rows');
    } finally {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $pdo->prepare('DELETE FROM cuti_saldo WHERE id_pegawai = ? AND periode_tahun = ?')->execute([$pegId, 2095]);
    }
};

$tests['test_cuti_ensure_saldo_parallel_10_no_deadlock'] = static function (): void {
    $pdo = Database::pdo();
    $pegId = (int) ($pdo->query('SELECT id_pegawai FROM pegawai ORDER BY id_pegawai ASC LIMIT 1')->fetchColumn() ?: 0);
    assertTrue($pegId > 0, 'Fixture pegawai required');
    $tahun = 2094;
    $pdo->prepare('DELETE FROM cuti_saldo WHERE id_pegawai = ? AND periode_tahun = ?')->execute([$pegId, $tahun]);
    $dir = sys_get_temp_dir() . '/saldo_test_' . bin2hex(random_bytes(4));
    mkdir($dir, 0777, true);
    $barrier = $dir . '/go';
    $worker = $dir . '/worker.php';
    file_put_contents($worker, '<?php require ' . var_export(dirname(__DIR__) . '/tests/bootstrap.php', true) . '; require_once ' . var_export(dirname(__DIR__) . '/models/CutiModel.php', true) . ';'
        . '$peg=(int)$argv[1]; $th=(int)$argv[2]; $b=(string)$argv[3]; $pdo=Database::pdo();'
        . 'file_put_contents(dirname($b)."/ready_".getmypid(),"1"); $d=microtime(true)+10; while(!is_file($b)&&microtime(true)<$d){usleep(20000);}'
        . 'try{$m=new CutiModel($pdo);$pdo->beginTransaction();$m->ensureSaldo($peg,$th,true);$pdo->commit();echo "OK";}'
        . 'catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();echo "FAIL:".$e->getMessage();exit(1);}');
    $procs = [];
    try {
        for ($i = 0; $i < 10; $i++) {
            $cmd = [PHP_BINARY, '-d', 'display_errors=0', $worker, (string) $pegId, (string) $tahun, $barrier];
            $p = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pp);
            fclose($pp[0]);
            $procs[$i] = [$p, $pp];
        }
        $deadline = microtime(true) + 10;
        while (count(glob($dir . '/ready_*')) < 10 && microtime(true) < $deadline) {
            usleep(20000);
        }
        touch($barrier);
        $ok = 0; $errs = [];
        foreach ($procs as [$p, $pp]) {
            $out = trim((string) stream_get_contents($pp[1]));
            $err = trim((string) stream_get_contents($pp[2]));
            fclose($pp[1]); fclose($pp[2]);
            $rc = proc_close($p);
            if ($rc === 0 && $out === 'OK') { $ok++; } else { $errs[] = $out . ' ' . $err; }
        }
        $rows = (int) $pdo->query("SELECT COUNT(*) FROM cuti_saldo WHERE id_pegawai = {$pegId} AND periode_tahun = {$tahun}")->fetchColumn();
        assertSame(10, $ok, '10 parallel ensureSaldo(forUpdate) must all succeed (no deadlock 1213): ' . implode(' | ', array_slice($errs, 0, 2)));
        assertSame(1, $rows, 'Parallel ensureSaldo must leave exactly one saldo row');
    } finally {
        foreach ($procs as [$p, $pp]) {
            try { if (is_resource($p)) { proc_terminate($p); } } catch (Throwable) {}
        }
        foreach (glob($dir . '/*') ?: [] as $f) { @unlink($f); }
        @rmdir($dir);
        $pdo->prepare('DELETE FROM cuti_saldo WHERE id_pegawai = ? AND periode_tahun = ?')->execute([$pegId, $tahun]);
    }
};

$passed = 0;
$failed = 0;
foreach ($tests as $name => $fn) {
    try {
        $fn();
        echo "PASS: {$name}\n";
        $passed++;
    } catch (Throwable $e) {
        echo "FAIL: {$name} — {$e->getMessage()}\n";
        $failed++;
    }
}

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
