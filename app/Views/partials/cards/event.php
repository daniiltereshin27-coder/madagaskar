<?php
/**
 * Карточка мероприятия: картинка 16:10, название, дата и время.
 * @var array $ev
 * @var bool|null $past
 * @var bool|null $reveal
 */
use App\Models\Event;

$past = $past ?? false;
?>
<article class="card event-card<?= ($reveal ?? true) ? ' reveal' : '' ?><?= $past ? ' event-card--past' : '' ?>">
    <div class="card__media">
        <?= $ev['image'] ? picture($ev['image'], $ev['title'], '(min-width: 1024px) 420px, (min-width: 768px) 50vw, 100vw') : '' ?>
        <?php if ((int) $ev['lottery'] === 1 && !$past): ?>
            <span class="badge badge--solid card__flag"><?= icon('gift', 'icon-sm') ?>Розыгрыш</span>
        <?php endif; ?>
    </div>
    <div class="card__body">
        <h3 class="card__title"><a class="card__link" href="<?= e(Event::url($ev)) ?>"><?= typo($ev['title']) ?></a></h3>
        <p class="card__meta card__meta--date"><?= icon('calendar-days') ?><?= e($past ? ru_date($ev['starts_at'], true) : Event::when($ev)) ?></p>
    </div>
</article>
