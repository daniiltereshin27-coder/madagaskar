<?php
/**
 * Главная: 1 — слайдер с видео и поиском, 2 — 8 иконок, 3 — карусель баннеров, 4 — этажи, 5 — табы арендаторов,
 * 6 — «Для покупателей», 7 — «Детям», 8 — «Видеопоздравление», 9 — «Премьеры в кино», 10 — футер (в layout).
 * @var array $slides @var array $carousel @var array $floors @var array $tabs
 * @var array $shoppers @var array $kids @var array $movies @var array $meta
 */
$poster = setting('hero_poster');
$kino = setting('url_kino');
$quick = [
    ['Акции', '/promotions/', 'percent', 'rose'],
    ['Магазины', '/shops/', 'shopping-bag', 'peach'],
    ['Еда', '/restaurants/', 'utensils', 'lemon'],
    ['Развлечения', '/entertainment/', 'gamepad-2', 'lavender'],
    ['Кино', $kino, 'clapperboard', 'sky'],
    ['Детям', '#kids', 'toy-brick', 'mint'],
    ['Парковка', '/contacts/#parking', 'square-parking', 'sky'],
    ['Мероприятия', '/events/', 'party-popper', 'peach'],
];
$floorTones = ['1' => 'peach', '2' => 'mint', '3' => 'lavender', '4' => 'sky'];
// Второй слайд — копия первого с текстом и кнопкой (если текст задан в админке)
$textSlide = setting('hero_title') !== '' || setting('hero_button') !== '';
$bannerOffset = 1 + (int) $textSlide;
$slideCount = $bannerOffset + count($slides);
?>
<h1 class="visually-hidden"><?= typo($meta['h1']) ?></h1>

<!-- 1. Первый экран -->
<section class="container hero-wrap" aria-label="Главное">
    <div class="hero" data-slider data-autoplay="7000" aria-roledescription="carousel">
        <div class="hero__track">
            <div class="hero__slide is-active" role="group" aria-roledescription="slide" aria-label="1 из <?= $slideCount ?>">
                <?= picture($poster, '', '100vw', ['class' => 'hero__media', 'loading' => 'eager', 'fetchpriority' => 'high']) ?>
                <video class="hero__media hero__video" autoplay muted loop playsinline preload="none" aria-hidden="true" poster="<?= e($poster) ?>-1920.webp"
                       data-src-webm="<?= e(setting('hero_video_webm')) ?>" data-src-mp4="<?= e(setting('hero_video_mp4')) ?>"></video>
            </div>
            <?php if ($textSlide): ?>
                <div class="hero__slide hero__slide--text" role="group" aria-roledescription="slide" aria-label="2 из <?= $slideCount ?>" aria-hidden="true">
                    <?= picture($poster, '', '100vw', ['class' => 'hero__media']) ?>
                    <video class="hero__media hero__video" muted loop playsinline preload="none" aria-hidden="true" poster="<?= e($poster) ?>-1920.webp"
                           data-src-webm="<?= e(setting('hero_video_webm')) ?>" data-src-mp4="<?= e(setting('hero_video_mp4')) ?>"></video>
                    <div class="hero__content">
                        <?php if (setting('hero_title') !== ''): ?>
                            <p class="hero__title"><?= typo(setting('hero_title')) ?></p>
                        <?php endif; ?>
                        <?php if (setting('hero_subtitle') !== ''): ?>
                            <p class="hero__subtitle"><?= typo(setting('hero_subtitle')) ?></p>
                        <?php endif; ?>
                        <?php if (setting('hero_button') !== ''): ?>
                            <a class="btn btn--lg" href="<?= e(setting('hero_link') ?: '/promotions/') ?>" tabindex="-1"><?= e(setting('hero_button')) ?></a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
            <?php foreach ($slides as $i => $b): ?>
                <div class="hero__slide hero__slide--banner" role="group" aria-roledescription="slide" aria-label="<?= $i + $bannerOffset + 1 ?> из <?= $slideCount ?>" aria-hidden="true">
                    <a href="<?= e($b['link'] ?: '#') ?>" tabindex="-1">
                        <?php if ($b['image_mobile'] !== ''): ?>
                            <?= picture($b['image_mobile'], $b['title'], '100vw', ['class' => 'hero__media hero__media--mobile']) ?>
                        <?php endif; ?>
                        <?= picture($b['image'], $b['title'], '100vw', ['class' => 'hero__media' . ($b['image_mobile'] !== '' ? ' hero__media--desktop' : '')]) ?>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>

        <form class="hero__search" action="/search/" method="get" role="search">
            <label class="visually-hidden" for="hero-q">Поиск</label>
            <?= icon('search', 'hero__search-icon') ?>
            <input id="hero-q" class="hero__search-input" type="search" name="q" placeholder="Найти магазин, кафе или акцию" required minlength="2" autocomplete="off">
            <button class="hero__search-btn" type="submit" aria-label="Найти"><?= icon('search') ?></button>
        </form>

        <?php if ($slideCount > 1): ?>
            <div class="hero__controls">
                <button type="button" class="hero__pause" data-slider-pause aria-label="Остановить прокрутку"><?= icon('pause') ?><?= icon('play') ?></button>
                <div class="hero__dots" data-slider-dots>
                    <?php for ($i = 0; $i < $slideCount; $i++): ?>
                        <button type="button" class="hero__dot<?= $i === 0 ? ' is-active' : '' ?>" aria-label="Слайд <?= $i + 1 ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>></button>
                    <?php endfor; ?>
                </div>
            </div>
            <button type="button" class="hero__arrow hero__arrow--prev icon-btn" data-slider-prev aria-label="Предыдущий слайд"><?= icon('chevron-left') ?></button>
            <button type="button" class="hero__arrow hero__arrow--next icon-btn" data-slider-next aria-label="Следующий слайд"><?= icon('chevron-right') ?></button>
        <?php endif; ?>
    </div>
</section>

<!-- 2. Иконки-ссылки -->
<nav class="container quick" aria-label="Быстрые ссылки">
    <ul class="quick__list" data-reveal-group>
        <?php foreach ($quick as [$title, $href, $icon, $tone]): ?>
            <?php $ext = str_starts_with($href, 'http'); ?>
            <li class="reveal">
                <a class="quick__item" href="<?= e($href) ?>"<?= $ext ? ' target="_blank" rel="noopener" data-goal="click_kino"' : '' ?>>
                    <span class="icon-circle icon-circle--lg tone-<?= $tone ?>"><?= icon($icon) ?></span>
                    <span class="quick__label"><?= e($title) ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</nav>

<!-- 3. Карусель баннеров -->
<?php if ($carousel): ?>
<section class="container section section--tight" aria-label="Спецпредложения">
    <div class="carousel" data-carousel>
        <ul class="carousel__track banners" data-carousel-track>
            <?php foreach ($carousel as $b): ?>
                <li class="carousel__item">
                    <a class="banner-card" href="<?= e($b['link'] ?: '#') ?>">
                        <?= picture($b['image'], $b['title'], '(min-width: 1024px) 420px, (min-width: 768px) 50vw, 88vw') ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
        <div class="carousel__bar">
            <span class="carousel__progress" aria-hidden="true"><span data-carousel-thumb></span></span>
            <button type="button" class="carousel__arrow icon-btn" data-carousel-prev aria-label="Назад"><?= icon('chevron-left') ?></button>
            <button type="button" class="carousel__arrow icon-btn" data-carousel-next aria-label="Вперёд"><?= icon('chevron-right') ?></button>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- 4. Этажи -->
<section class="container section" aria-labelledby="floors-title">
    <h2 class="visually-hidden" id="floors-title">Этажи</h2>
    <ul class="floors" data-reveal-group>
        <?php foreach ($floors as $n => $f): ?>
            <li class="reveal">
                <a class="floor-card tone-<?= $floorTones[$n] ?>" href="/shops/?floor=<?= $n ?>">
                    <span class="floor-card__head"><span class="floor-card__num"><?= $n ?></span> этаж <?= icon('arrow-right', 'floor-card__arrow') ?></span>
                    <span class="floor-card__text">
                        <?= $f['count'] ?> <?= plural($f['count'], 'арендатор', 'арендатора', 'арендаторов') ?><?= $f['names'] ? ': ' . e(implode(', ', $f['names'])) . ($f['count'] > count($f['names']) ? '…' : '') : '' ?>
                    </span>
                    <svg class="floor-card__wave" viewBox="0 0 400 80" preserveAspectRatio="none" aria-hidden="true"><path d="M0 50 C120 80 220 10 400 20 L400 80 L0 80Z"/></svg>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</section>

<!-- 5. Табы арендаторов -->
<section class="container section" aria-label="Арендаторы">
    <div class="tabs-head">
        <div class="tabs" role="tablist" aria-label="Разделы" data-tabs>
            <?php $first = true; foreach ($tabs as $code => [$title]): ?>
                <button type="button" class="tab" role="tab" id="tab-<?= $code ?>" aria-controls="panel-<?= $code ?>" aria-selected="<?= $first ? 'true' : 'false' ?>"<?= $first ? '' : ' tabindex="-1"' ?> data-all-link="/<?= $code ?>/" data-all-label="<?= e(App\Models\Section::byCode($code)['all_label'] ?? 'Смотреть все') ?>"><?= e($title) ?></button>
            <?php $first = false; endforeach; ?>
        </div>
        <a class="link-arrow" href="/shops/" data-tabs-all><?= e(App\Models\Section::byCode('shops')['all_label'] ?? 'Смотреть все') ?><?= icon('arrow-right') ?></a>
    </div>
    <?php $first = true; foreach ($tabs as $code => [$title, $items]): ?>
        <div class="grid grid-4 tenants-grid" role="tabpanel" id="panel-<?= $code ?>" aria-labelledby="tab-<?= $code ?>"<?= $first ? '' : ' hidden' ?> data-reveal-group>
            <?php foreach ($items as $t): ?>
                <?= partial('partials/cards/tenant', ['t' => $t]) ?>
            <?php endforeach; ?>
        </div>
    <?php $first = false; endforeach; ?>
</section>

<!-- 6. Для покупателей -->
<?php if ($shoppers): ?>
<section class="container section" aria-labelledby="shoppers-title">
    <?= partial('partials/section-head', ['title' => 'Для покупателей', 'id' => 'shoppers-title']) ?>
    <ul class="grid grid-3 perks" data-reveal-group>
        <?php foreach ($shoppers as $s): ?>
            <li class="perk reveal">
                <span class="icon-circle perk__icon tone-<?= e($s['tone']) ?>"><?= icon($s['icon'] ?: 'sparkles') ?></span>
                <div>
                    <h3 class="perk__title">
                        <?php if ($s['link'] !== ''): ?><a class="card__link" href="<?= e($s['link']) ?>"><?= typo($s['title']) ?></a><?php else: ?><?= typo($s['title']) ?><?php endif; ?>
                    </h3>
                    <?php if ($s['text'] !== ''): ?><p class="perk__text"><?= typo($s['text']) ?></p><?php endif; ?>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<!-- 7. Детям -->
<?php if ($kids): ?>
<section class="container section" id="kids" aria-labelledby="kids-title">
    <div class="kids">
        <div class="kids__intro">
            <?= icon('butterfly', 'kids__icon') ?>
            <h2 id="kids-title">Детям</h2>
            <p class="kids__lead">Развлечения, детские магазины и зоны отдыха — всё для семьи под одной крышей</p>
        </div>
        <ul class="kids__grid" data-reveal-group>
            <?php foreach ($kids as $k): ?>
                <li class="card kids-card reveal">
                    <div class="card__media"><?= $k['image'] ? picture($k['image'], $k['title'], '(min-width: 1024px) 420px, (min-width: 768px) 50vw, 100vw') : '' ?></div>
                    <div class="kids-card__body">
                        <h3 class="kids-card__title">
                            <?php if ($k['link'] !== ''): ?><a class="card__link" href="<?= e($k['link']) ?>"><?= typo($k['title']) ?></a><?php else: ?><?= typo($k['title']) ?><?php endif; ?>
                        </h3>
                        <?php if ($k['text'] !== ''): ?><p class="kids-card__text"><?= typo($k['text']) ?></p><?php endif; ?>
                        <?php if ($k['link'] !== ''): ?><?= icon('arrow-right', 'kids-card__arrow') ?><?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
<?php endif; ?>

<!-- 8. Видеопоздравление -->
<section class="container section" aria-labelledby="greeting-title">
    <div class="greeting reveal">
        <div class="greeting__media"><?= picture('/assets/img/video-greeting', 'Большой экран в атриуме ТРЦ «Мадагаскар»', '(min-width: 1024px) 720px, 100vw') ?></div>
        <div class="greeting__body">
            <h2 id="greeting-title">Видеопоздравление на экранах ТРЦ</h2>
            <p class="greeting__lead">Поздравьте близких на большом экране ТРЦ — именное видео покажем в атриуме в выбранный день.</p>
            <?= partial('partials/forms/greeting') ?>
        </div>
    </div>
</section>

<!-- 9. Премьеры в кино -->
<?php if ($movies): ?>
<section class="container section" aria-labelledby="cinema-title">
    <?= partial('partials/section-head', ['title' => 'Премьеры в кино', 'id' => 'cinema-title', 'link' => ['Вся афиша', $kino, true, 'click_kino']]) ?>
    <div class="carousel" data-carousel>
        <ul class="carousel__track movies" data-carousel-track>
            <?php foreach ($movies as $m): ?>
                <li class="carousel__item movie">
                    <a class="movie__link" href="<?= e($m['link'] ?: $kino) ?>" target="_blank" rel="noopener" data-goal="click_kino">
                        <span class="movie__poster">
                            <?= $m['poster'] ? picture($m['poster'], 'Постер фильма «' . $m['title'] . '»', '(min-width: 1024px) 250px, 45vw') : '' ?>
                            <?php if ($m['age'] !== ''): ?><span class="badge badge--neutral movie__age"><?= e($m['age']) ?></span><?php endif; ?>
                        </span>
                        <span class="movie__title"><?= e($m['title']) ?></span>
                        <span class="movie__meta"><?= e(implode(' · ', array_filter([$m['premiere'] ? 'с ' . ru_date($m['premiere']) : '', $m['genre']]))) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
        <div class="carousel__bar">
            <span class="carousel__progress" aria-hidden="true"><span data-carousel-thumb></span></span>
            <button type="button" class="carousel__arrow icon-btn" data-carousel-prev aria-label="Назад"><?= icon('chevron-left') ?></button>
            <button type="button" class="carousel__arrow icon-btn" data-carousel-next aria-label="Вперёд"><?= icon('chevron-right') ?></button>
        </div>
    </div>
</section>
<?php endif; ?>
