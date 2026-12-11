<?php
/**
 * Общий макет страницы сайта.
 * @var string $content
 * @var array  $meta
 */
$favicon = setting('favicon_path');
// На локальной разработке счётчик не подключаем, чтобы не портить статистику рабочего сайта
$metrikaId = App\Core\Config::isDev() ? '' : setting('metrika_id');
// Временное сравнение палитр (см. partials/palette-switch.php)
$palettePreview = (bool) App\Core\Config::get('palette_preview', true);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= e($meta['title']) ?></title>
    <meta name="description" content="<?= e($meta['description']) ?>">
    <link rel="canonical" href="<?= e($meta['canonical']) ?>">
<?php if ($meta['robots']): ?>
    <meta name="robots" content="<?= e($meta['robots']) ?>">
<?php endif; ?>
<?php if (setting('webmaster_meta') !== ''): ?>
    <meta name="yandex-verification" content="<?= e(setting('webmaster_meta')) ?>">
<?php endif; ?>
    <meta property="og:type" content="<?= e($meta['og_type']) ?>">
    <meta property="og:site_name" content="ТРЦ «Мадагаскар»">
    <meta property="og:locale" content="ru_RU">
    <meta property="og:title" content="<?= e($meta['h1'] ?: $meta['title']) ?>">
    <meta property="og:description" content="<?= e($meta['description']) ?>">
    <meta property="og:url" content="<?= e($meta['canonical']) ?>">
    <meta property="og:image" content="<?= e($meta['og_image']) ?>">
    <meta name="theme-color" content="#FAF7F3">

    <link rel="preload" href="/assets/fonts/manrope-cyrillic-800.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/assets/fonts/inter-cyrillic-400.woff2" as="font" type="font/woff2" crossorigin>
<?= $meta['preload'] ?? '' ?>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<?php if ($favicon !== ''): ?>
    <link rel="icon" href="<?= e($favicon) ?>">
<?php else: ?>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
<?php endif; ?>
    <script>document.documentElement.classList.add('js')</script>
<?php if ($palettePreview): ?>
    <script>(function(){var p;try{p=new URLSearchParams(location.search).get('palette');if(p)localStorage.setItem('palette',p);else p=localStorage.getItem('palette')}catch(e){}if(p==='brand')document.documentElement.dataset.palette='brand'})()</script>
<?php endif; ?>
<?php foreach ($meta['schema'] as $schema): ?>
    <script type="application/ld+json"><?= json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<?php endforeach; ?>
</head>
<body class="<?= e($meta['body_class']) ?>"<?= $metrikaId !== '' ? ' data-metrika="' . e($metrikaId) . '"' : '' ?>>
<a class="skip-link" href="#main">К содержимому</a>

<?= partial('partials/header') ?>

<main id="main">
<?= $content ?>
</main>

<?= partial('partials/footer') ?>
<?= $palettePreview ? partial('partials/palette-switch') : '' ?>

<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<script src="<?= e(asset('js/analytics.js')) ?>" defer></script>
<?php if ($metrikaId !== ''): ?>
<?= partial('partials/metrika', ['id' => $metrikaId]) ?>
<?php endif; ?>
</body>
</html>
