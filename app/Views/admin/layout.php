<?php
/**
 * Каркас админки: боковое меню + содержимое.
 * @var string $content @var string $title @var array|null $user @var array|null $flash @var int $newRequests
 */
$isAdmin = ($user['role'] ?? '') === 'admin';
$path = current_path();
$menu = [
    '' => [
        ['Сводка', '/admin/', 'house'],
        ['Заявки', '/admin/requests/', 'mail', $newRequests],
    ],
    'Каталог' => [
        ['Арендаторы', '/admin/tenants/', 'store'],
        ['Категории', '/admin/categories/', 'layers'],
        ['Разделы каталога', '/admin/sections/', 'building-2'],
    ],
    'Контент' => [
        ['Акции', '/admin/promotions/', 'percent'],
        ['Мероприятия', '/admin/events/', 'calendar'],
    ],
    'Главная' => [
        ['Первый экран и тексты', '/admin/hero/', 'play'],
        ['Баннеры', '/admin/banners/', 'image'],
        ['Покупателям и детям', '/admin/home_blocks/', 'sparkles'],
    ],
    'Страницы' => [
        ['«Арендаторам»', '/admin/tenant-page/', 'users'],
        ['«Реклама»', '/admin/adv-page/', 'megaphone'],
        ['Рекламные форматы', '/admin/adv_formats/', 'monitor'],
        ['Страницы и SEO', '/admin/pages/', 'scan-search'],
        ['Редиректы 301', '/admin/redirects/', 'arrow-up-right'],
    ],
];
if ($isAdmin) {
    $menu['Администрирование'] = [
        ['Пользователи', '/admin/users/', 'user'],
        ['Настройки сайта', '/admin/settings/', 'sliders-horizontal'],
    ];
}
?><!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($title) ?> — админка <?= e(setting('site_name_short')) ?></title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('admin/admin.css')) ?>">
    <script src="<?= e(asset('admin/admin.js')) ?>" defer></script>
</head>
<body class="adm">
<aside class="adm-side" id="adm-side">
    <a class="adm-brand" href="/admin/">
        <span class="adm-brand__mark"><?= icon('butterfly') ?></span>
        <span><b><?= e(setting('site_name_short')) ?></b><small>управление сайтом</small></span>
    </a>
    <nav class="adm-nav" aria-label="Разделы админки">
        <?php foreach ($menu as $group => $items): ?>
            <?php if ($group !== ''): ?><div class="adm-nav__group"><?= e($group) ?></div><?php endif; ?>
            <?php foreach ($items as $it): ?>
                <?php $on = $it[1] === '/admin/' ? $path === '/admin/' : str_starts_with($path, $it[1]); ?>
                <a class="adm-nav__link<?= $on ? ' is-active' : '' ?>" href="<?= e($it[1]) ?>"<?= $on ? ' aria-current="page"' : '' ?>>
                    <?= icon($it[2]) ?><span><?= e($it[0]) ?></span>
                    <?php if (!empty($it[3])): ?><span class="adm-badge"><?= (int) $it[3] ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>
    <div class="adm-side__foot">
        <a class="adm-nav__link" href="/" target="_blank" rel="noopener"><?= icon('external-link') ?><span>Открыть сайт</span></a>
        <a class="adm-nav__link<?= $path === '/admin/profile/' ? ' is-active' : '' ?>" href="/admin/profile/"><?= icon('user') ?><span><?= e($user['name'] ?: $user['email']) ?></span></a>
        <form method="post" action="/admin/logout/">
            <?= csrf_field() ?>
            <button class="adm-nav__link" type="submit"><?= icon('arrow-left') ?><span>Выйти</span></button>
        </form>
    </div>
</aside>
<div class="adm-main">
    <header class="adm-top">
        <button class="adm-burger" type="button" aria-controls="adm-side" aria-expanded="false" data-adm-menu><?= icon('menu', '', 'Меню') ?></button>
        <h1 class="adm-title"><?= e($title) ?></h1>
    </header>
    <?php if ($flash): ?>
        <div class="adm-alert adm-alert--<?= $flash[0] === 'error' ? 'error' : 'ok' ?>" role="status"><?= icon($flash[0] === 'error' ? 'info' : 'check') ?><?= e($flash[1]) ?></div>
    <?php endif; ?>
    <?= $content ?>
</div>
</body>
</html>
