<?php
/** Страница 404: «4» + машущая фирменная бабочка + «4», кнопки, поиск, ссылки на разделы. */
$links = [['Магазины', '/shops/', 'shopping-bag', 'peach'], ['Еда', '/restaurants/', 'utensils', 'lemon'],
    ['Развлечения', '/entertainment/', 'gamepad-2', 'lavender'], ['Акции', '/promotions/', 'percent', 'rose']];
?>
<section class="container not-found">
    <div class="not-found__code" aria-hidden="true">
        <span>4</span>
        <span class="not-found__fly">
            <?= icon('butterfly', 'nf-wing nf-wing--l') ?>
            <?= icon('butterfly', 'nf-wing nf-wing--r') ?>
        </span>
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
