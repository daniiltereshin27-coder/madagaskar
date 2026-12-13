<?php
/**
 * Контакты: адрес, телефоны, e-mail, часы, парковка, соцсети; карта; «Как добраться» (#route), «Парковка» (#parking);
 * форма «Задайте нам вопрос».
 * @var array $meta
 */
$lat = setting('geo_lat');
$lon = setting('geo_lon');
$phones = array_values(array_filter([setting('phone_main'), setting('phone_second')]));
// Виджет Яндекс.Карт без ключа (map-widget). Маршрут — открывает Яндекс.Карты с точкой назначения.
// Карта из Конструктора Яндекс.Карт (без рекламного блока) — адрес задаётся в настройках; иначе — бесплатный виджет.
$mapSrc = setting('map_embed_src') ?: 'https://yandex.ru/map-widget/v1/?ll=' . $lon . '%2C' . $lat . '&z=16&pt=' . $lon . '%2C' . $lat . '%2Cpm2rdm';
$routeHref = 'https://yandex.ru/maps/?rtext=~' . $lat . '%2C' . $lon . '&rtt=auto';
?>
<div class="container page-head">
    <?= partial('partials/breadcrumbs', ['items' => $meta['breadcrumbs']]) ?>
    <h1><?= typo($meta['h1']) ?></h1>
</div>

<div class="container contacts">
    <div class="block contacts__info">
        <ul class="contact-list">
            <li><span class="icon-circle tone-peach"><?= icon('map-pin') ?></span><div><b>Адрес:</b><span><?= e(setting('address')) ?></span></div></li>
            <li><span class="icon-circle tone-lavender"><?= icon('phone') ?></span><div><b>Телефон:</b>
                <?php foreach ($phones as $p): ?><a href="<?= e(phone_href($p)) ?>" data-goal="click_phone"><?= e($p) ?></a><?php endforeach; ?>
            </div></li>
            <li><span class="icon-circle tone-mint"><?= icon('mail') ?></span><div><b>E-mail:</b><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></div></li>
            <li><span class="icon-circle tone-peach"><?= icon('clock') ?></span><div><b>Режим работы:</b><span>ежедневно <?= e(setting('hours_open')) ?>–<?= e(setting('hours_close')) ?></span></div></li>
            <li><span class="icon-circle tone-sky"><?= icon('square-parking') ?></span><div><b>Парковка:</b><span>520 машиномест, бесплатно</span></div></li>
        </ul>
        <div class="contacts__actions">
            <a class="btn btn--lg" href="<?= e($routeHref) ?>" target="_blank" rel="noopener" data-goal="click_route"><?= icon('navigation') ?>Построить маршрут</a>
            <ul class="socials socials--lg">
                <?php foreach (site_socials() as [$code, $label, $url]): ?>
                    <li><a class="social social--<?= e($code) ?>" href="<?= e($url) ?>" target="_blank" rel="noopener" aria-label="<?= e($label) ?>" data-goal="click_social" data-goal-param="<?= e($code) ?>"><?= icon($code) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <div class="contacts__map" data-map-src="<?= e($mapSrc) ?>" data-title="ТРЦ «Мадагаскар» на карте">
        <div class="contacts__map-stub">
            <button type="button" class="btn" data-map-show hidden><?= icon('map') ?>Показать карту</button>
            <a class="btn btn--secondary btn--sm" href="https://yandex.ru/maps/?pt=<?= e($lon) ?>,<?= e($lat) ?>&z=16" target="_blank" rel="noopener">
                Открыть в Яндекс Картах <?= icon('external-link', 'icon-sm') ?>
            </a>
        </div>
    </div>
</div>

<div class="container grid grid-2 section section--sm route-grid">
    <section class="block" id="route" aria-labelledby="route-title">
        <h2 class="h3 route-title" id="route-title"><span class="icon-circle tone-sky"><?= icon('navigation') ?></span>Как добраться</h2>
        <h3 class="route-sub">На общественном транспорте</h3>
        <div class="prose"><?= setting('route_transport') ?></div>
        <h3 class="route-sub">На автомобиле</h3>
        <div class="prose"><?= setting('route_car') ?></div>
    </section>
    <section class="block" id="parking" aria-labelledby="parking-title">
        <h2 class="h3 route-title" id="parking-title"><span class="icon-circle tone-sky"><?= icon('square-parking') ?></span>Парковка</h2>
        <div class="prose"><?= setting('parking_text') ?></div>
    </section>
</div>

<section class="container section section--sm" aria-labelledby="ask-title">
    <div class="block ask">
        <h2 id="ask-title">Задайте нам вопрос</h2>
        <?= partial('partials/forms/question') ?>
    </div>
</section>
