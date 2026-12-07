<?php
/** Вход в админку. @var string|null $error @var string $email */
?><!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Вход — админка <?= e(setting('site_name_short')) ?></title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('admin/admin.css')) ?>">
</head>
<body class="adm adm--login">
<main class="adm-login">
    <div class="adm-brand adm-brand--center">
        <span class="adm-brand__mark"><?= icon('butterfly') ?></span>
        <span><b><?= e(setting('site_name_short')) ?></b><small>управление сайтом</small></span>
    </div>
    <form class="adm-card adm-login__form" method="post" action="/admin/login/">
        <h1>Вход</h1>
        <?php if ($error): ?><div class="adm-alert adm-alert--error" role="alert"><?= icon('info') ?><?= e($error) ?></div><?php endif; ?>
        <?= csrf_field() ?>
        <label class="adm-field">
            <span class="adm-label">E-mail</span>
            <input class="adm-input" type="email" name="email" value="<?= e($email) ?>" autocomplete="username" required autofocus>
        </label>
        <label class="adm-field">
            <span class="adm-label">Пароль</span>
            <input class="adm-input" type="password" name="password" autocomplete="current-password" required>
        </label>
        <button class="adm-btn adm-btn--primary adm-btn--block" type="submit">Войти</button>
    </form>
    <a class="adm-login__back" href="/">← На сайт</a>
</main>
</body>
</html>
