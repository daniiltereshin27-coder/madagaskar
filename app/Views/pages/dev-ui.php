<?php
/** Витрина дизайн-системы (только env = dev): токены, шрифты, иконки, компоненты. */
$colors = ['--bg' => '#FAF7F3', '--surface' => '#FFFFFF', '--text' => '#1B1E24', '--muted' => '#6B6F76', '--accent' => '#DA532C', '--accent-hover' => '#C2461F'];
$tones = ['peach' => 'shopping-bag', 'lemon' => 'utensils', 'lavender' => 'gamepad-2', 'sky' => 'clapperboard', 'mint' => 'baby', 'rose' => 'percent'];
$icons = ['search', 'clock', 'map', 'map-pin', 'phone', 'mail', 'menu', 'x', 'arrow-right', 'arrow-up-right', 'chevron-down', 'calendar', 'sliders-horizontal', 'square-parking', 'wifi', 'banknote', 'gift', 'luggage', 'users', 'shield-check', 'store', 'link', 'user', 'send', 'navigation', 'play', 'pause', 'car', 'sparkles', 'ticket', 'vk', 'telegram', 'max', 'dzen', 'butterfly'];
?>
<div class="container">
    <nav aria-label="Хлебные крошки"><ol class="breadcrumbs"><li><a href="/">Главная</a></li><li><span aria-current="page">Дизайн-система</span></li></ol></nav>
    <h1>Дизайн-система</h1>

    <section class="section">
        <h2>Цвета</h2>
        <div class="grid grid-3" style="margin-top:24px">
            <?php foreach ($colors as $name => $hex): ?>
                <div class="card"><div style="height:72px;background:<?= $hex ?>;border-bottom:1px solid var(--line)"></div>
                    <div class="card__body"><b><?= $name ?></b><span class="muted text-sm"><?= $hex ?></span></div></div>
            <?php endforeach; ?>
        </div>
        <div style="display:flex;gap:24px;flex-wrap:wrap;margin-top:24px" data-reveal-group>
            <?php foreach ($tones as $tone => $ic): ?>
                <div class="reveal" style="text-align:center">
                    <span class="icon-circle icon-circle--lg tone-<?= $tone ?>"><?= icon($ic) ?></span>
                    <div class="text-sm muted" style="margin-top:8px"><?= $tone ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="section stack">
        <h2>Типографика</h2>
        <p class="h1">H1 Заголовок 48/56 Manrope 800</p>
        <p class="h2">H2 Для покупателей 36/44</p>
        <p class="h3">H3 Детские площадки — 4 этаж 22/28</p>
        <p>Текст Inter 16/24: Развлечения, детские магазины и зоны отдыха — всё для семьи под одной крышей.</p>
        <p class="text-sm muted">Мелкий 13/18: Сегодня 10:00–21:00</p>
    </section>

    <section class="section">
        <h2>Логотип</h2>
        <div style="display:flex;gap:32px;align-items:center;flex-wrap:wrap;margin-top:24px">
            <?= partial('partials/logo') ?>
            <div style="background:var(--dark);padding:20px 28px;border-radius:var(--radius-card)"><?= partial('partials/logo', ['variant' => 'light']) ?></div>
        </div>
    </section>

    <section class="section">
        <h2>Кнопки и ссылки</h2>
        <div style="display:flex;gap:16px;flex-wrap:wrap;align-items:center;margin-top:24px">
            <a class="btn" href="#">Оставить заявку</a>
            <a class="btn btn--secondary" href="#"><?= icon('sliders-horizontal') ?> Подбор магазинов</a>
            <a class="btn btn--ghost" href="#"><?= icon('arrow-left') ?> Все мероприятия</a>
            <a class="btn btn--sm btn--secondary" href="#">Реклама</a>
            <a class="btn btn--sm" href="#">Аренда</a>
            <a class="link-arrow" href="#">Все магазины <?= icon('arrow-right') ?></a>
            <button class="icon-btn" type="button" aria-label="Вперёд"><?= icon('chevron-right') ?></button>
        </div>
    </section>

    <section class="section">
        <h2>Чипсы, табы, бейджи</h2>
        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:24px">
            <a class="chip chip--square" href="#">1</a><a class="chip chip--square is-active" href="#">2</a><a class="chip chip--square" href="#">3</a><a class="chip chip--square" href="#">4</a><a class="chip" href="#">Уличный парк</a>
            <a class="chip" href="#"><?= icon('map-pin') ?> Посмотреть на карте ТРЦ</a>
            <a class="chip" href="#"><?= icon('percent') ?> Акции</a>
        </div>
        <div class="tabs" role="tablist" style="margin-top:24px">
            <button class="tab" role="tab" aria-selected="true">Магазины</button>
            <button class="tab" role="tab" aria-selected="false">Еда</button>
            <button class="tab" role="tab" aria-selected="false">Развлечения</button>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:24px">
            <span class="badge">2 этаж</span>
            <span class="badge badge--neutral">2 этаж · место 2-14</span>
            <span class="badge badge--outline">3 этаж</span>
            <span class="badge badge--solid"><?= icon('store') ?> Яхонт · 1 этаж</span>
            <span class="badge badge--neutral"><?= icon('calendar', 'accent') ?> 10–30 ноября</span>
        </div>
    </section>

    <section class="section">
        <h2>Карточки</h2>
        <div class="grid grid-3" style="margin-top:24px" data-reveal-group>
            <?php foreach (['kids-playground' => 'Весёлый городок — 4 этаж', 'kids-trampoline' => 'Батутный парк Razgon — 4 этаж', 'kids-stores' => 'Детские магазины — 2 и 3 этаж'] as $img => $t): ?>
                <a class="card reveal" href="#">
                    <div class="card__media"><?= picture('/assets/img/' . $img, $t, '(min-width:1024px) 400px, 100vw') ?></div>
                    <div class="card__body"><span class="card__title"><?= e($t) ?></span><span class="badge badge--neutral" style="align-self:flex-start"><?= icon('calendar', 'accent') ?> до 31 декабря</span></div>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="section">
        <h2>Форма</h2>
        <form class="block form-grid form-grid--2" style="margin-top:24px" onsubmit="return false">
            <label class="field field--icon is-pill"><span class="visually-hidden">Ваше имя</span><input class="input input--pill" placeholder="Ваше имя"><?= icon('user') ?></label>
            <label class="field field--icon is-pill"><span class="visually-hidden">Телефон</span><input class="input input--pill" type="tel" placeholder="Телефон"><?= icon('phone') ?></label>
            <label class="field"><span class="field__label">Профиль бизнеса</span><select class="select"><option>Одежда</option><option>Еда</option></select></label>
            <label class="field"><span class="field__label">Площадь</span><input class="input" placeholder="Нужная площадь"></label>
            <label class="field span-2"><span class="visually-hidden">Сообщение</span><textarea class="textarea" placeholder="Сообщение"></textarea></label>
            <label class="check span-2"><input type="checkbox" checked><span class="check__box"><?= icon('check') ?></span><span>Согласен на <a href="/privacy/">обработку персональных данных</a></span></label>
            <button class="btn span-2" type="submit">Отправить</button>
        </form>
    </section>

    <section class="section">
        <h2>Иконки (<?= count($icons) ?> из спрайта)</h2>
        <div style="display:flex;gap:18px;flex-wrap:wrap;margin-top:24px">
            <?php foreach ($icons as $i): ?><span title="<?= $i ?>"><?= icon($i, 'icon-lg') ?></span><?php endforeach; ?>
        </div>
    </section>

    <section class="section">
        <h2>Пагинация</h2>
        <nav class="pagination" aria-label="Страницы"><span aria-current="page">1</span><a href="#">2</a><a href="#">3</a><a href="#" aria-label="Следующая"><?= icon('arrow-right') ?></a></nav>
    </section>
</div>
