<?php
/**
 * Список действующих акций с фильтром по разделу.
 * @var array $items @var array $chips @var string $current @var array $meta
 */
?>
<div class="container page-head">
    <?= partial('partials/breadcrumbs', ['items' => $meta['breadcrumbs']]) ?>
    <h1><?= typo($meta['h1']) ?></h1>
    <?php if (count($chips) > 1): ?>
        <nav class="chips-row" aria-label="Подбор акций">
            <a class="chip<?= $current === '' ? ' is-active' : '' ?>" href="/promotions/"<?= $current === '' ? ' aria-current="true"' : '' ?>>Все акции</a>
            <?php foreach ($chips as $code => $title): ?>
                <a class="chip<?= $current === $code ? ' is-active' : '' ?>" href="/promotions/?section=<?= e($code) ?>"<?= $current === $code ? ' aria-current="true"' : '' ?>><?= e($title) ?></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
</div>

<div class="container list-section">
    <div data-results="promotions" aria-live="polite">
        <?php if ($items): ?>
            <div class="grid grid-3" data-reveal-group>
                <?php foreach ($items as $p): ?><?= partial('partials/cards/promo', ['p' => $p]) ?><?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty block">
                <span class="icon-circle icon-circle--lg tone-peach"><?= icon('percent') ?></span>
                <p class="h3">Сейчас акций нет</p>
                <p class="muted">Загляните позже или посмотрите афишу мероприятий.</p>
                <a class="btn btn--secondary" href="/events/">Мероприятия в ТРЦ</a>
            </div>
        <?php endif; ?>
    </div>
</div>
