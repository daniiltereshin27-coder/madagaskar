<?php
/**
 * Поиск: арендаторы (по разделам), акции, мероприятия.
 * @var string $q @var array $results @var array $meta
 */
use App\Models\Event;
use App\Models\Promotion;
use App\Models\Section;
use App\Models\Tenant;

$groups = [];
foreach ($results['tenants'] as $t) {
    $groups[$t['section_code']][] = $t;
}
$count = count($results['tenants']) + count($results['promotions']) + count($results['events']);
?>
<div class="container container--narrow page-head">
    <?= partial('partials/breadcrumbs', ['items' => $meta['breadcrumbs']]) ?>
    <h1>Результаты поиска</h1>
    <form class="search-big" action="/search/" method="get" role="search">
        <label class="visually-hidden" for="search-q">Что ищем</label>
        <?= icon('search', 'search-big__icon') ?>
        <input id="search-q" class="search-big__input" type="search" name="q" value="<?= e($q) ?>" placeholder="Магазин, кафе, акция или событие" required minlength="2" autocomplete="off"<?= $q === '' ? ' autofocus' : '' ?>>
        <button class="hero__search-btn" type="submit" aria-label="Найти"><?= icon('search') ?></button>
    </form>
    <?php if ($q !== ''): ?>
        <p class="muted search-count" role="status">
            <?= mb_strlen($q) < 2 ? 'Введите хотя бы 2 символа' : ($count ? 'Найдено: ' . $count : 'По запросу «' . e($q) . '» ничего не нашлось') ?>
        </p>
    <?php endif; ?>
</div>

<div class="container container--narrow">
    <?php foreach (Section::all() as $s): ?>
        <?php if (empty($groups[$s['code']])) continue; ?>
        <section class="search-group">
            <h2 class="search-group__title"><?= e($s['title']) ?></h2>
            <ul class="result-list">
                <?php foreach ($groups[$s['code']] as $t): ?>
                    <li>
                        <a class="result" href="<?= e(Tenant::url($t)) ?>">
                            <span class="result__thumb result__thumb--logo">
                                <?php if ($t['logo'] !== ''): ?><img src="<?= e($t['logo']) ?>" alt="" loading="lazy"><?php else: ?><?= e(mb_substr($t['title'], 0, 2)) ?><?php endif; ?>
                            </span>
                            <span class="result__text">
                                <span class="result__title"><?= typo($t['title']) ?></span>
                                <span class="result__meta"><?= e(Tenant::location($t)) ?><?= !empty($t['category']) ? ' · ' . e($t['category']) : '' ?></span>
                            </span>
                            <?= icon('chevron-right', 'result__arrow') ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endforeach; ?>

    <?php if ($results['promotions']): ?>
        <section class="search-group">
            <h2 class="search-group__title">Акции</h2>
            <ul class="result-list">
                <?php foreach ($results['promotions'] as $p): ?>
                    <li>
                        <a class="result" href="<?= e(Promotion::url($p)) ?>">
                            <span class="result__thumb"><?= $p['image'] ? picture($p['image'], '', '120px') : '' ?></span>
                            <span class="result__text">
                                <span class="result__title"><?= typo($p['title']) ?></span>
                                <span class="result__meta"><?= e(Promotion::dateLabel($p)) ?><?= $p['tenant_title'] ? ' · ' . e($p['tenant_title']) : '' ?></span>
                            </span>
                            <?= icon('chevron-right', 'result__arrow') ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <?php if ($results['events']): ?>
        <section class="search-group">
            <h2 class="search-group__title">Мероприятия</h2>
            <ul class="result-list">
                <?php foreach ($results['events'] as $ev): ?>
                    <li>
                        <a class="result" href="<?= e(Event::url($ev)) ?>">
                            <span class="result__thumb"><?= $ev['image'] ? picture($ev['image'], '', '120px') : '' ?></span>
                            <span class="result__text">
                                <span class="result__title"><?= typo($ev['title']) ?></span>
                                <span class="result__meta"><?= e(ru_date($ev['starts_at'], true)) ?><?= Event::isPast($ev) ? ' · прошло' : '' ?></span>
                            </span>
                            <?= icon('chevron-right', 'result__arrow') ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <?php if ($q !== '' && !$count): ?>
        <div class="empty block">
            <span class="icon-circle icon-circle--lg tone-peach"><?= icon('scan-search') ?></span>
            <p class="h3">Ничего не нашлось</p>
            <p class="muted">Проверьте написание или загляните в разделы:</p>
            <div class="chips-row chips-row--center">
                <a class="chip" href="/shops/">Магазины</a><a class="chip" href="/restaurants/">Еда</a>
                <a class="chip" href="/entertainment/">Развлечения</a><a class="chip" href="/promotions/">Акции</a>
            </div>
        </div>
    <?php endif; ?>
</div>
