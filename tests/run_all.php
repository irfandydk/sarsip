<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Forbidden');
}

$suites = [
    'test_migrations_and_helpers.php',
    'test_auth_rbac_csrf_fileview.php',
    'test_admin_master_and_backup.php',
    'test_numbering_perka_bnpp.php',
    'test_arsip_retention_laporan.php',
    'test_ttd_qr_and_pdf_tools.php',
    'test_doc_canvas_engine.php',
    'test_pegawai_and_cuti.php',
    'test_keuangan_master_and_dashboard.php',
    'test_sppd_and_sptjm.php',
    'test_esppd_docs_and_laporan.php',
    'test_security_audit.php',
    'test_audit_fixes.php',
    'test_keuangan_apbn_arsip_sppd.php',
    'test_jra_pemberkasan_aski.php',
    'test_pejabat_layout_and_user_mgmt.php',
    'test_pengadaan_integration.php',
    'test_surat_dinas_official_suite.php',
    'test_audit_remediation_and_coverage.php',
];

$testsDir = __DIR__;
$passed = 0;
$failed = [];
$startAll = microtime(true);

echo "=== E-SAR (sarsip) Full Test Suite Runner ===\n\n";

foreach ($suites as $idx => $file) {
    $num = $idx + 1;
    $path = $testsDir . '/' . $file;
    echo sprintf("[%02d/%02d] Running %s ...\n", $num, count($suites), $file);

    if (!is_file($path)) {
        echo "  -> FAIL (file not found: {$file})\n\n";
        $failed[] = $file;
        continue;
    }

    $t0 = microtime(true);
    $output = [];
    $exitCode = 0;
    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($path) . ' 2>&1', $output, $exitCode);
    $elapsed = microtime(true) - $t0;

    foreach ($output as $line) {
        echo '  ' . $line . "\n";
    }

    if ($exitCode === 0) {
        $passed++;
        echo sprintf("  -> PASS (%.2fs)\n\n", $elapsed);
    } else {
        $failed[] = $file;
        echo sprintf("  -> FAIL (exit %d, %.2fs)\n\n", $exitCode, $elapsed);
    }
}

$totalElapsed = microtime(true) - $startAll;
$total = count($suites);
echo "=== Summary ===\n";
echo sprintf("Passed: %d/%d | Failed: %d | Elapsed: %.2fs\n", $passed, $total, count($failed), $totalElapsed);

if ($failed !== []) {
    echo "Failed suites: " . implode(', ', $failed) . "\n";
    exit(1);
}

echo "ALL {$total} TEST SUITES PASSED.\n";
exit(0);
