<?php
/**
 * Шапка: строка 1 — часы, карта, как добраться, телефоны, соцсети, Реклама/Аренда;
 * строка 2 — логотип, меню, поиск. Sticky: при скролле остаётся только строка 2.
 * На мобильных — логотип, поиск и бургер; всё остальное в выезжающем меню.
 */
$phones = array_values(array_filter([setting('phone_main'), setting('phone_second')]));
?>
<header class="site-header" data-header>
    <div class="topbar">
        <div class="container topbar__in">
            <ul class="topbar__list">
                <li class="topbar__item"><?= icon('clock') ?> Сегодня <?= e(App\Core\Settings::todayHours()) ?></li>
                <li class="topbar__item"><button type="button" class="topbar__link" data-scheme-open><?= icon('map') ?> Карта ТРЦ</button></li>
                <li class="topbar__item"><a class="topbar__link" href="/contacts/#route" data-goal="click_route"><?= icon('map-pin') ?> Как добраться</a></li>
            </ul>
            <div class="topbar__right">
                <div class="topbar__phones">
                    <?= icon('phone') ?>
                    <?php foreach ($phones as $i => $phone): ?>
                        <a class="topbar__link<?= $i > 0 ? ' topbar__phone-2' : '' ?>" href="<?= e(phone_href($phone)) ?>" data-goal="click_phone"><?= e($phone) ?></a>
                    <?php endforeach; ?>
                </div>
                <ul class="socials">
                    <?php foreach (site_socials() as [$code, $label, $url]): ?>
                        <li><a class="social social--<?= e($code) ?>" href="<?= e($url) ?>" target="_blank" rel="noopener" aria-label="<?= e($label) ?>" data-goal="click_social" data-goal-param="<?= e($code) ?>"><?= icon($code) ?></a></li>
                    <?php endforeach; ?>
                </ul>
                <a class="btn btn--xs btn--secondary<?= is_active('/advertising/') ? ' is-current' : '' ?>" href="/advertising/"<?= is_active('/advertising/') ? ' aria-current="page"' : '' ?>>Реклама</a>
                <a class="btn btn--xs" href="/tenant/" data-goal="click_rent_button">Аренда</a>
            </div>
        </div>
    </div>

    <div class="navbar">
        <div class="container navbar__in">
            <?= partial('partials/logo') ?>
            <nav class="nav" aria-label="Основное меню">
                <ul class="nav__list">
                    <?php foreach (site_menu() as [$title, $href]): ?>
                        <li><a class="nav__link" href="<?= e($href) ?>"<?= is_active($href) ? ' aria-current="page"' : '' ?>><?= e($title) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </nav>
            <button type="button" class="navbar__btn" aria-expanded="false" aria-controls="header-search" data-search-toggle>
                <?= icon('search', 'icon-lg') ?><span class="visually-hidden">Поиск</span>
            </button>
            <button type="button" class="navbar__btn navbar__burger" aria-expanded="false" aria-controls="mobile-menu" data-menu-toggle>
                <?= icon('menu', 'icon-lg') ?><span class="visually-hidden">Меню</span>
            </button>
        </div>

        <div class="header-search" id="header-search" hidden>
            <div class="container">
                <form class="search-form" action="/search/" method="get" role="search" data-search-form>
                    <label class="field field--icon is-pill search-form__field">
                        <span class="visually-hidden">Поиск по сайту</span>
                        <input class="input input--pill" type="search" name="q" placeholder="Поиск по ТРЦ" autocomplete="off" required minlength="2">
                        <?= icon('search') ?>
                    </label>
                    <button class="btn" type="submit">Найти</button>
                </form>
            </div>
        </div>
    </div>
</header>

<div class="mobile-menu" id="mobile-menu" role="dialog" aria-modal="true" aria-label="Меню" hidden data-mobile-menu>
    <div class="mobile-menu__panel">
        <div class="mobile-menu__head">
            <?= partial('partials/logo') ?>
            <button type="button" class="navbar__btn" data-menu-close><?= icon('x', 'icon-lg') ?><span class="visually-hidden">Закрыть меню</span></button>
        </div>
        <nav aria-label="Меню">
            <ul class="mobile-menu__nav">
                <?php foreach (site_menu() as [$title, $href]): ?>
                    <li><a href="<?= e($href) ?>"<?= is_active($href) ? ' aria-current="page"' : '' ?>><?= e($title) ?><?= icon('chevron-right') ?></a></li>
                <?php endforeach; ?>
            </ul>
        </nav>
        <ul class="mobile-menu__info">
            <li><?= icon('clock') ?> Сегодня <?= e(App\Core\Settings::todayHours()) ?></li>
            <li><button type="button" data-scheme-open><?= icon('map') ?> Карта ТРЦ</button></li>
            <li><a href="/contacts/#route" data-goal="click_route"><?= icon('map-pin') ?> Как добраться</a></li>
            <?php foreach ($phones as $phone): ?>
                <li><a href="<?= e(phone_href($phone)) ?>" data-goal="click_phone"><?= icon('phone') ?> <?= e($phone) ?></a></li>
            <?php endforeach; ?>
        </ul>
        <ul class="socials socials--lg">
            <?php foreach (site_socials() as [$code, $label, $url]): ?>
                <li><a class="social social--<?= e($code) ?>" href="<?= e($url) ?>" target="_blank" rel="noopener" aria-label="<?= e($label) ?>" data-goal="click_social" data-goal-param="<?= e($code) ?>"><?= icon($code) ?></a></li>
            <?php endforeach; ?>
        </ul>
        <div class="mobile-menu__buttons">
            <a class="btn btn--secondary<?= is_active('/advertising/') ? ' is-current' : '' ?>" href="/advertising/"<?= is_active('/advertising/') ? ' aria-current="page"' : '' ?>>Реклама</a>
            <a class="btn" href="/tenant/" data-goal="click_rent_button">Аренда</a>
        </div>
    </div>
</div>
