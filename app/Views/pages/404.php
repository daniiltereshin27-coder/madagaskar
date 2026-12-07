<?php
/** Страница 404: «4» + машущая бабочка + «4», кнопки, поиск, ссылки на разделы. */
$links = [['Магазины', '/shops/', 'shopping-bag', 'peach'], ['Еда', '/restaurants/', 'utensils', 'lemon'],
    ['Развлечения', '/entertainment/', 'gamepad-2', 'lavender'], ['Акции', '/promotions/', 'percent', 'rose']];
?>
<section class="container not-found">
    <div class="not-found__code" aria-hidden="true">
        <span>4</span>
        <svg class="not-found__fly" viewBox="0 0 120 100" fill="none" stroke-linecap="round" stroke-linejoin="round">
            <g class="nf-wing nf-wing--l">
                <path d="M58 40C52 22 36 8 20 9 6 10 5 28 14 40c6 8 16 11 26 10-10 4-18 13-16 24 2 11 16 12 24 2 4-5 8-12 10-19" fill="#F28C38" stroke="#5A2E14" stroke-width="3"/>
                <path d="M22 18c8 2 18 10 26 22M18 32c10 0 22 4 32 10" stroke="#5A2E14" stroke-width="2" opacity=".5"/>
            </g>
            <g class="nf-wing nf-wing--r">
                <path d="M62 40c6-18 22-32 38-31 14 1 15 19 6 31-6 8-16 11-26 10 10 4 18 13 16 24-2 11-16 12-24 2-4-5-8-12-10-19" fill="#F28C38" stroke="#5A2E14" stroke-width="3"/>
                <path d="M98 18c-8 2-18 10-26 22M102 32c-10 0-22 4-32 10" stroke="#5A2E14" stroke-width="2" opacity=".5"/>
            </g>
            <path d="M60 34v40" stroke="#5A2E14" stroke-width="6"/>
            <path d="M58 32c-3-8-8-12-12-14M62 32c3-8 8-12 12-14" stroke="#5A2E14" stroke-width="2.5"/>
        </svg>
        <span>4</span>
    </div>
    <h1 class="not-found__title">Страница улетела</h1>
    <p class="not-found__text">Похоже, такой страницы нет. Попробуйте найти нужное через поиск или разделы</p>
    <form class="search-big not-found__search" action="/search/" method="get" role="search">
        <label class="visually-hidden" for="nf-q">Поиск</label>
        <?= icon('search', 'search-big__icon') ?>
        <input id="nf-q" class="search-big__input" type="search" name="q" placeholder="Найти магазин, кафе или акцию" required minlength="2">
        <button class="hero__search-btn" type="submit" aria-label="Найти"><?= icon('search') ?></button>
    </form>
    <div class="not-found__buttons">
        <a class="btn btn--lg" href="/">На главную</a>
        <a class="btn btn--lg btn--secondary" href="/shops/">В каталог</a>
    </div>
    <ul class="not-found__links">
        <?php foreach ($links as [$title, $href, $ic, $tone]): ?>
            <li><a class="quick__item" href="<?= $href ?>"><span class="icon-circle icon-circle--lg tone-<?= $tone ?>"><?= icon($ic) ?></span><span class="quick__label"><?= $title ?></span></a></li>
        <?php endforeach; ?>
    </ul>
</section>
