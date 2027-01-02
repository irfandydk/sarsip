<?php
declare(strict_types=1);

$currentUser = AuthHelper::user();
$role = $currentUser ? (string) $currentUser['role'] : 'administrator';
$appName = isset($settings['nama_aplikasi']) && $settings['nama_aplikasi'] !== ''
    ? (string) $settings['nama_aplikasi']
    : APP_NAME_DEFAULT;
$docTitle = isset($pageTitle) && $pageTitle !== ''
    ? (string) $pageTitle
    : $appName;
$flashItems = FlashHelper::consume();
$flashJson = json_encode($flashItems, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE html>
<html lang="id" data-role="<?= SecurityHelper::e($role) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <meta name="csrf-token" content="<?= SecurityHelper::e(CsrfHelper::token()) ?>">
    <title><?= SecurityHelper::e($docTitle) ?></title>
    <link rel="icon" type="image/png" href="<?= SecurityHelper::e(AppUrlHelper::asset('LOGO_APP_20260218023346.png')) ?>">
    <script>
        (function () {
            try {
                if (localStorage.getItem('esar_theme') === 'dark') {
                    document.documentElement.classList.add('dark');
                }
                if (localStorage.getItem('esar_sidebar_min') === '1') {
                    document.documentElement.classList.add('sidebar-minimized');
                }
            } catch (e) {}
        })();
        window.APP_BASE_PATH = <?= json_encode(AppUrlHelper::basePath(), JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) ?>;
        window.APP_BASE_URL = <?= json_encode(AppUrlHelper::baseUrl(), JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) ?>;
        window.CSRF_TOKEN = <?= json_encode(CsrfHelper::token(), JSON_HEX_TAG) ?>;
    </script>
    <link rel="stylesheet" href="<?= SecurityHelper::e(AppUrlHelper::asset('css/tailwind.css')) ?>">
    <link rel="expect" href="#app-header" blocking="render">
    <link rel="stylesheet" href="<?= SecurityHelper::e(AppUrlHelper::asset('vendor/sweetalert2/sweetalert2.min.css')) ?>">
    <noscript><style>[data-dt-root][data-dt-state="loading"] .dt-pro-table > tbody { display: table-row-group !important; } [data-dt-root] .dt-pro-skeleton { display: none !important; }</style></noscript>
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased dark:bg-slate-950 dark:text-slate-100"
      data-perm-module="<?= SecurityHelper::e(AuthHelper::currentModule()) ?>"
      data-perm-edit="<?= AuthHelper::canEditCurrent() ? '1' : '0' ?>"
      data-perm-delete="<?= AuthHelper::canDeleteCurrent() ? '1' : '0' ?>">
    <a href="#app-main" class="skip-link">Langsung ke konten utama</a>
    <div id="app-nav-progress" aria-hidden="true" class="app-nav-progress no-print"></div>
    <div class="flex min-h-screen">
        <?php require SARSIP_ROOT . '/views/components/sidebar.php'; ?>

        <div class="flex min-w-0 flex-1 flex-col">
            <?php require SARSIP_ROOT . '/views/components/header.php'; ?>

            <main id="app-main" tabindex="-1" class="relative flex-1 p-4 focus:outline-none sm:p-6 lg:p-8">
                <?= $content ?? '' ?>
            </main>

            <footer class="no-print border-t border-slate-200 px-6 py-4 text-center text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
                &copy; <?= date('Y') ?> <span class="font-semibold text-slate-700 dark:text-slate-300"><?= SecurityHelper::e($appName) ?></span> &mdash; Kantor Pencarian dan Pertolongan Kelas A Kendari.
            </footer>
        </div>
    </div>

    <script id="flashMessages" type="application/json"><?= $flashJson ?: '[]' ?></script>
    <script src="<?= SecurityHelper::e(AppUrlHelper::asset('vendor/sweetalert2/sweetalert2.all.min.js')) ?>"></script>
    <script src="<?= SecurityHelper::e(AppUrlHelper::asset('js/app.js')) ?>"></script>
    <script src="<?= SecurityHelper::e(AppUrlHelper::asset('js/datatable_pro.js')) ?>"></script>
    <script src="<?= SecurityHelper::e(AppUrlHelper::asset('js/modal_picker.js')) ?>"></script>
    <?php if (!empty($extraScripts) && is_array($extraScripts)): ?>
        <?php foreach ($extraScripts as $scriptPath): ?>
            <script src="<?= SecurityHelper::e(AppUrlHelper::asset((string) $scriptPath)) ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
