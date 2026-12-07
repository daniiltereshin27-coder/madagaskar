<?php
/**
 * Страница акции.
 * @var array $promo @var array $others @var array $meta
 */
use App\Models\Section;

$p = $promo;
$tenantUrl = $p['tenant_slug'] ? '/' . $p['section_code'] . '/' . $p['tenant_slug'] . '/' : '';
?>
<div class="container page-head">
    <?= partial('partials/breadcrumbs', ['items' => $meta['breadcrumbs']]) ?>
    <h1><?= typo($meta['h1']) ?></h1>
    <div class="chips-row">
        <span class="chip chip--static chip--soft"><?= icon('calendar-days') ?><?= e($p['date_from'] ? ru_date($p['date_from']) . ' – ' . ru_date($p['date_to']) : 'до ' . ru_date($p['date_to'], true)) ?></span>
        <?php if ($tenantUrl): ?>
            <a class="chip is-active" href="<?= e($tenantUrl) ?>"><?= icon('store') ?><?= e($p['tenant_title']) ?> · <?= e(Section::floorLabel((string) $p['tenant_floor'])) ?></a>
        <?php endif; ?>
    </div>
</div>

<article class="container detail">
    <?php if ($p['image']): ?>
        <div class="detail__cover"><?= picture($p['image'], $p['title'], '(min-width: 1280px) 1280px, 100vw', ['loading' => 'eager', 'fetchpriority' => 'high']) ?></div>
    <?php endif; ?>
    <div class="detail__body">
        <?php if ($p['subtitle'] !== ''): ?><h2><?= e($p['subtitle']) ?></h2><?php endif; ?>
        <div class="prose prose--wide"><?= $p['body'] ?></div>
        <?php if ($tenantUrl): ?>
            <a class="btn btn--lg detail__cta" href="<?= e($tenantUrl) ?>">Перейти в магазин<?= icon('arrow-right') ?></a>
        <?php endif; ?>
    </div>
</article>

<?php if ($others): ?>
<section class="container section section--sm" aria-labelledby="others-title">
    <?= partial('partials/section-head', ['title' => 'Другие акции', 'id' => 'others-title', 'link' => ['Все акции', '/promotions/']]) ?>
    <div class="grid grid-3" data-reveal-group>
        <?php foreach ($others as $o): ?><?= partial('partials/cards/promo', ['p' => $o]) ?><?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
