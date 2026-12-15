<?php
/**
 * Каталог: магазины / еда / развлечения / услуги — один шаблон.
 * @var array $section @var array $categories @var array $filters @var array $items
 * @var int $total @var int $page @var string $path @var array $meta
 */
use App\Models\Section;
use App\Models\Tenant;

$hasFilters = $filters['floor'] !== '' || $filters['cat'] !== '' || $filters['sort'] !== 'az';
?>
<div class="container page-head">
    <?= partial('partials/breadcrumbs', ['items' => $meta['breadcrumbs']]) ?>
    <div class="page-head__row">
        <h1><?= typo($meta['h1']) ?></h1>
        <div class="page-head__actions">
            <button type="button" class="btn btn--secondary filter-toggle" aria-expanded="<?= $hasFilters ? 'true' : 'false' ?>" aria-controls="catalog-filter" data-filter-toggle>
                <?= icon('sliders-horizontal') ?><?= e($section['filter_label'] ?: 'Подбор') ?>
            </button>
            <button type="button" class="map-link" data-scheme-open><?= icon('map') ?><span>Карта ТРЦ</span></button>
        </div>
    </div>
</div>

<div class="container">
    <div class="filter-panel<?= $hasFilters ? ' is-open' : '' ?>">
        <div class="filter-clip">
            <form class="filter" id="catalog-filter" action="<?= e($path) ?>" method="get" data-filter>
                <fieldset class="filter__group filter__group--floor">
                    <legend class="filter__label">Этаж</legend>
                    <div class="filter__chips">
                        <label class="chip-radio">
                            <input type="radio" name="floor" value=""<?= $filters['floor'] === '' ? ' checked' : '' ?>><span class="chip chip--square">Все</span>
                        </label>
                        <?php foreach (Section::FLOORS as $value => $label): ?>
                            <label class="chip-radio">
                                <input type="radio" name="floor" value="<?= e($value) ?>"<?= $filters['floor'] === (string) $value ? ' checked' : '' ?>>
                                <span class="chip chip--square"><?= e($value === 'park' ? $label : (string) $value) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
                <label class="filter__group">
                    <span class="filter__label">Тематика</span>
                    <select class="select" name="cat">
                        <option value="">Все тематики</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= e($c['slug']) ?>"<?= $filters['cat'] === $c['slug'] ? ' selected' : '' ?>><?= e($c['title']) ?> (<?= (int) $c['n'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="filter__group">
                    <span class="filter__label">Сортировка</span>
                    <select class="select" name="sort">
                        <?php foreach (Tenant::SORTS as $value => $label): ?>
                            <option value="<?= e($value) ?>"<?= $filters['sort'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <div class="filter__actions">
                    <button class="btn" type="submit">Применить</button>
                    <?php if ($hasFilters): ?>
                        <a class="filter__reset" href="<?= e($path) ?>">Сбросить</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div data-results="catalog" aria-live="polite">
        <p class="catalog-count muted" role="status">
            <?= $total ?> <?= plural($total, 'место', 'места', 'мест') ?><?= $hasFilters ? ' по выбранным условиям' : '' ?>
        </p>

        <?php if ($items): ?>
            <div class="grid catalog-grid" data-reveal-group>
                <?php foreach ($items as $t): ?>
                    <?= partial('partials/cards/tenant', ['t' => $t, 'full' => true]) ?>
                <?php endforeach; ?>
            </div>
            <?= partial('partials/pagination', ['total' => $total, 'perPage' => Tenant::PER_PAGE, 'page' => $page, 'path' => $path]) ?>
        <?php else: ?>
            <div class="empty block">
                <span class="icon-circle icon-circle--lg tone-peach"><?= icon('scan-search') ?></span>
                <p class="h3">Ничего не нашлось</p>
                <p class="muted">Попробуйте выбрать другой этаж или тематику.</p>
                <a class="btn btn--secondary" href="<?= e($path) ?>">Показать все</a>
            </div>
        <?php endif; ?>
    </div>
</div>
