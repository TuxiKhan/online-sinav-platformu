<?php
$pageTitle = 'Giriş';
$user = null;
$script = null;
require __DIR__ . '/../includes/header.php';
?>
<section class="auth-card card">
    <h1>Oturum aç</h1>
    <p class="muted">Hazır öğrenci veya öğretmen hesabınızla giriş yapın.</p>

    <?php if (!empty($error)): ?>
        <div class="alert alert-error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="index.php?action=login" class="stack">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label>
            Kullanıcı adı
            <input type="text" name="username" autocomplete="username" required autofocus
                   maxlength="100" value="<?= e($username ?? '') ?>">
        </label>
        <label>
            Parola
            <input type="password" name="password" autocomplete="current-password" required maxlength="255">
        </label>
        <button class="button button-primary" type="submit">Giriş yap</button>
    </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
