<?php $pageTitle='Вход'; require __DIR__.'/../header.php'; ?>
<section class="panel login"><h1>Вход в LMS</h1><form method="post"><input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>"><label>Логин<input name="username" autocomplete="username" required></label><label>Пароль<input type="password" name="password" autocomplete="current-password" required></label><button>Войти</button></form></section>
<?php require __DIR__.'/../footer.php'; ?>
