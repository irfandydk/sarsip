<?php
declare(strict_types=1);

$docTitle = isset($pageTitle) && $pageTitle !== ''
    ? (string) $pageTitle
    : APP_NAME_DEFAULT;
$flashItems = FlashHelper::consume();
$flashJson = json_encode($flashItems, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE html>
<html lang="id" data-role="administrator">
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
            } catch (e) {}
        })();
        window.APP_BASE_PATH = <?= json_encode(AppUrlHelper::basePath(), JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) ?>;
        window.APP_BASE_URL = <?= json_encode(AppUrlHelper::baseUrl(), JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) ?>;
        window.CSRF_TOKEN = <?= json_encode(CsrfHelper::token(), JSON_HEX_TAG) ?>;
    </script>
    <link rel="stylesheet" href="<?= SecurityHelper::e(AppUrlHelper::asset('css/tailwind.css')) ?>">
    <link rel="stylesheet" href="<?= SecurityHelper::e(AppUrlHelper::asset('vendor/sweetalert2/sweetalert2.min.css')) ?>">
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased dark:bg-slate-950 dark:text-slate-100">
    <?= $content ?? '' ?>

    <script id="flashMessages" type="application/json"><?= $flashJson ?: '[]' ?></script>
    <script src="<?= SecurityHelper::e(AppUrlHelper::asset('vendor/sweetalert2/sweetalert2.all.min.js')) ?>"></script>
    <script src="<?= SecurityHelper::e(AppUrlHelper::asset('js/app.js')) ?>"></script>
    <?php if (!empty($extraScripts) && is_array($extraScripts)): ?>
        <?php foreach ($extraScripts as $scriptPath): ?>
            <script src="<?= SecurityHelper::e(AppUrlHelper::asset((string) $scriptPath)) ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
