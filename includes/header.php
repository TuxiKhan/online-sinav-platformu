<?php
/** @var string $pageTitle */
/** @var array|null $user */
/** @var string|null $script */
$flash = pull_flash();
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | Online Sınav</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <?php if (!empty($script)): ?>
        <script src="assets/js/<?= e($script) ?>" defer></script>
    <?php endif; ?>
</head>
<body>
<header class="site-header">
    <div class="container header-content">
        <a class="brand" href="index.php">Online Sınav</a>
        <?php if ($user !== null): ?>
            <div class="user-area">
                <span><?= e($user['full_name']) ?> · <?= $user['role'] === 'teacher' ? 'Öğretmen' : 'Öğrenci' ?></span>
                <form method="post" action="index.php?action=logout">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <button class="button button-secondary button-small" type="submit">Çıkış</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</header>
<main class="container main-content">
    <?php if ($flash !== null): ?>
        <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
            <?= e($flash['message']) ?>
        </div>
    <?php endif; ?>
