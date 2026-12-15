<?php
/** Все разделы ТРЦ на этаже, включая кафе, услуги и развлечения. */
use App\Models\Section;
use App\Models\Tenant;
?>
<div class="container page-head">
    <?= partial('partials/breadcrumbs', ['items' => $meta['breadcrumbs']]) ?>
    <div class="page-head__row">
        <h1><?= e($meta['h1']) ?></h1>
        <button type="button" class="map-link" data-scheme-open data-floor="<?= e($floor) ?>"><?= icon('map') ?><span>Карта ТРЦ</span></button>
    </div>
    <nav class="chips-row floor-nav" aria-label="Этажи ТРЦ">
        <?php foreach (['1', '2', '3', '4'] as $n): ?>
            <a class="chip" href="/floors/<?= $n ?>/"<?= $n === $floor ? ' aria-current="true"' : '' ?>><?= e(Section::floorLabel($n)) ?></a>
        <?php endforeach; ?>
    </nav>
</div>
<div class="container">
    <div data-results="floors" aria-live="polite">
        <p class="catalog-count muted"><?= $total ?> <?= plural($total, 'место', 'места', 'мест') ?></p>
        <div class="grid catalog-grid" data-reveal-group>
            <?php foreach ($items as $t): ?>
                <?= partial('partials/cards/tenant', ['t' => $t, 'full' => true]) ?>
            <?php endforeach; ?>
        </div>
        <?= partial('partials/pagination', ['total' => $total, 'perPage' => Tenant::PER_PAGE, 'page' => $page, 'path' => $path]) ?>
    </div>
</div>
