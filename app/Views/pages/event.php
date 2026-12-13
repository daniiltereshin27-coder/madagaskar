<?php
/**
 * Страница мероприятия (+ форма лотереи, если включена в админке).
 * @var array $event @var bool $isPast @var array $others @var array $meta
 */
use App\Models\Event;

$ev = $event;
?>
<div class="container page-head">
    <?= partial('partials/breadcrumbs', ['items' => $meta['breadcrumbs']]) ?>
    <div class="page-head__row page-head__row--top">
        <h1><?= typo($meta['h1']) ?></h1>
        <span class="chip chip--static chip--soft chip--lg"><?= icon('calendar-days') ?><?= e(ru_date($ev['starts_at'], $isPast)) ?></span>
    </div>
    <div class="chips-row">
        <?php $time = Event::when($ev); $time = trim(substr($time, strlen(ru_date($ev['starts_at']))), ', '); ?>
        <?php if ($time !== ''): ?><span class="chip chip--static"><?= icon('clock') ?><?= e($time) ?></span><?php endif; ?>
        <?php if ($ev['place'] !== ''): ?><span class="chip chip--static"><?= icon('map-pin') ?><?= e($ev['place']) ?></span><?php endif; ?>
        <?php if ($isPast): ?><span class="chip chip--static">Мероприятие прошло</span><?php endif; ?>
    </div>
</div>

<article class="container detail">
    <?php if ($ev['image']): ?>
        <div class="detail__cover"><?= picture($ev['image'], $ev['title'], '(min-width: 1328px) 1280px, (min-width: 768px) calc(100vw - 48px), calc(100vw - 32px)', ['loading' => 'eager', 'fetchpriority' => 'high']) ?></div>
    <?php endif; ?>
    <div class="detail__body">
        <div class="prose prose--wide"><?= $ev['body'] ?></div>
        <?php if ($ev['rules_url'] !== ''): ?>
            <p class="detail__rules"><a class="link-arrow" href="<?= e($ev['rules_url']) ?>" target="_blank" rel="noopener">Правила акции<?= icon('arrow-up-right') ?></a></p>
        <?php endif; ?>
    </div>

    <?php if ($ev['images']): ?>
        <ul class="gallery" data-reveal-group>
            <?php foreach ($ev['images'] as $i => $img): ?>
                <li class="gallery__item reveal"><?= picture($img['image'], $ev['title'] . ' — фото ' . ($i + 1), '(min-width: 1024px) 320px, 50vw') ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if ((int) $ev['lottery'] === 1 && !$isPast): ?>
        <section class="lottery block" id="lottery" aria-labelledby="lottery-title">
            <div class="lottery__intro">
                <span class="icon-circle icon-circle--lg tone-peach"><?= icon('gift') ?></span>
                <h2 id="lottery-title">Записаться на лотерею</h2>
                <p class="muted">Совершите покупку в магазинах ТРЦ, сфотографируйте чек и заполните форму. Мы пришлём подтверждение участия.</p>
            </div>
            <?= partial('partials/forms/lottery', ['event' => $ev]) ?>
        </section>
    <?php endif; ?>

    <a class="btn btn--secondary detail__back" href="/events/"><?= icon('arrow-left') ?>Все мероприятия</a>
</article>

<?php if ($others): ?>
<section class="container section section--sm" aria-labelledby="others-title">
    <?= partial('partials/section-head', ['title' => 'Другие события', 'id' => 'others-title', 'link' => ['Все мероприятия', '/events/']]) ?>
    <div class="grid grid-3" data-reveal-group>
        <?php foreach ($others as $o): ?><?= partial('partials/cards/event', ['ev' => $o, 'past' => Event::isPast($o + ['ends_at' => $o['ends_at'] ?? null])]) ?><?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
