<?php
declare(strict_types=1);

$docTitle = isset($pageTitle) && $pageTitle !== ''
    ? (string) $pageTitle
    : 'Cetak Dokumen — ' . APP_NAME_DEFAULT;
$pageOrientation = ($orientation ?? 'portrait') === 'landscape' ? 'landscape' : 'portrait';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SecurityHelper::e($docTitle) ?></title>
    <link rel="stylesheet" href="<?= SecurityHelper::e(AppUrlHelper::asset('css/tailwind.css')) ?>">
    <style>
        @page {
            size: A4 <?= $pageOrientation ?>;
            margin: 12mm;
        }
    </style>
</head>
<body class="bg-white text-black antialiased">
    <?= $content ?? '' ?>
</body>
</html>
