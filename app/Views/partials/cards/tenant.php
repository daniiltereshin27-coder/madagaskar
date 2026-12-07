<?php
/**
 * Карточка арендатора.
 * @var array $t
 * @var bool|null $full   каталог: бейдж «N этаж · место X», ссылки «Акции» и «Показать на схеме»
 * @var bool|null $photo  «Похожие»: фото магазина вместо логотипа (если фото есть)
 */
use App\Models\Section;
use App\Models\Tenant;

$full = $full ?? false;
$photo = ($photo ?? false) && $t['photo'] !== '';
$url = Tenant::url($t);
$floor = Section::floorLabel((string) $t['floor']);
?>
<article class="card tenant-card<?= $photo ? ' tenant-card--photo' : '' ?> reveal">
    <?php if ($photo): ?>
        <div class="card__media tenant-card__photo"><?= picture($t['photo'], $t['title'], '(min-width: 1024px) 300px, 50vw') ?></div>
    <?php else: ?>
        <div class="tenant-card__logo">
            <?php if ($t['logo'] !== ''): ?>
                <img src="<?= e($t['logo']) ?>" alt="<?= e($t['title']) ?>" loading="lazy" decoding="async">
            <?php else: ?>
                <span class="tenant-card__wordmark" aria-hidden="true"><?= e($t['title']) ?></span>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <div class="tenant-card__body">
        <?php if ($full): ?>
            <span class="badge badge--neutral tenant-card__place"><?= e($t['place'] !== '' ? $floor . ' · место ' . $t['place'] : $floor) ?></span>
        <?php endif; ?>
        <h3 class="tenant-card__title"><a class="card__link" href="<?= e($url) ?>"><?= e($t['title']) ?></a></h3>
        <?php if (!$full && !empty($t['category'])): ?>
            <p class="tenant-card__cat"><?= e($t['category']) ?></p>
        <?php endif; ?>
        <?php if ($full): ?>
            <div class="tenant-card__links">
                <?php if (!empty($t['has_promos'])): ?>
                    <a class="over tenant-card__link" href="<?= e($url) ?>#promos"><?= icon('percent', 'icon-sm') ?>Акции</a>
                <?php endif; ?>
                <?php if ($t['floor'] !== 'park'): ?>
                    <button type="button" class="over tenant-card__link" data-scheme-open data-floor="<?= e($t['floor']) ?>"
                            data-tenant="<?= e($t['title'] . ' — ' . Tenant::location($t)) ?>"><?= icon('map-pin', 'icon-sm') ?>Показать на схеме</button>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <span class="badge <?= $photo ? 'badge--outline' : '' ?> tenant-card__floor"><?= e($floor) ?></span>
        <?php endif; ?>
    </div>
</article>
