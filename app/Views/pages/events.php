<?php
/**
 * Мероприятия: предстоящие сверху, ниже — «Прошедшие» с пагинацией.
 * @var array $upcoming @var ?array $lottery @var array $past @var int $total @var int $page @var array $meta
 */
use App\Models\Event;
?>
<div class="container page-head">
    <?= partial('partials/breadcrumbs', ['items' => $meta['breadcrumbs']]) ?>
    <div class="page-head__row">
        <h1><?= typo($meta['h1']) ?><?= $page > 1 ? '<span class="muted page-head__page"> — прошедшие, стр. ' . $page . '</span>' : '' ?></h1>
        <?php if ($upcoming && $past): ?>
            <a class="btn btn--secondary" href="#past"><?= icon('calendar-days') ?>Прошедшие события</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($lottery): ?>
<div class="container">
    <section class="lottery-banner" aria-labelledby="lottery-title">
        <?= picture('/uploads/demo/lottery-gift', '', '200px', ['class' => 'lottery-banner__img', 'width' => 424, 'height' => 298]) ?>
        <div class="lottery-banner__body">
            <h2 class="lottery-banner__title" id="lottery-title">Записаться на лотерею</h2>
            <p><?= e($lottery['title']) ?> — <?= e(Event::when($lottery)) ?>. Регистрируйте чеки и выигрывайте подарки от ТРЦ.</p>
        </div>
        <a class="btn btn--lg" href="<?= e(Event::url($lottery)) ?>#lottery">Записаться</a>
    </section>
</div>
<?php endif; ?>

<?php if ($upcoming): ?>
<section class="container list-section" aria-label="Предстоящие мероприятия">
    <div class="grid grid-3" data-reveal-group>
        <?php foreach ($upcoming as $i => $ev): ?><?= partial('partials/cards/event', ['ev' => $ev, 'reveal' => $i >= 3]) ?><?php endforeach; ?>
    </div>
</section>
<?php elseif ($page === 1): ?>
<div class="container list-section">
    <div class="empty block">
        <span class="icon-circle icon-circle--lg tone-lavender"><?= icon('party-popper') ?></span>
        <p class="h3">Скоро анонсируем новые события</p>
        <p class="muted">Следите за новостями в наших соцсетях.</p>
    </div>
</div>
<?php endif; ?>

<?php if ($past): ?>
<section class="container section section--sm" id="past" aria-labelledby="past-title">
    <?= partial('partials/section-head', ['title' => 'Прошедшие', 'id' => 'past-title']) ?>
    <div class="grid grid-3" data-reveal-group>
        <?php foreach ($past as $ev): ?><?= partial('partials/cards/event', ['ev' => $ev, 'past' => true]) ?><?php endforeach; ?>
    </div>
    <?= partial('partials/pagination', ['total' => $total, 'perPage' => Event::PAST_PER_PAGE, 'page' => $page, 'path' => '/events/']) ?>
</section>
<?php endif; ?>
