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
$photo = (bool) ($photo ?? false); // в «Похожих» все карточки одного вида: фото или заглушка с названием того же размера
$url = Tenant::url($t);
$floor = Section::floorLabel((string) $t['floor']);
?>
<article class="card tenant-card<?= $photo ? ' tenant-card--photo' : '' ?> reveal">
    <?php if ($photo): ?>
        <div class="card__media tenant-card__photo">
            <?php if ($t['photo'] !== ''): ?>
                <?= picture($t['photo'], $t['title'], '(min-width: 1024px) 300px, 50vw') ?>
            <?php elseif ($t['logo'] !== ''): ?>
                <span class="tenant-card__photo-logo"><img src="<?= e($t['logo']) ?>" alt="<?= e($t['title']) ?>" loading="lazy" decoding="async"></span>
            <?php else: ?>
                <span class="tenant-card__photo-stub"><span class="tenant-card__wordmark<?= mb_strlen($t['title']) > 12 ? ' tenant-card__wordmark--long' : '' ?>" aria-hidden="true"><?= e($t['title']) ?></span></span>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="tenant-card__logo">
            <?php if ($t['logo'] !== ''): ?>
                <img src="<?= e($t['logo']) ?>" alt="<?= e($t['title']) ?>" loading="lazy" decoding="async">
            <?php else: ?>
                <span class="tenant-card__wordmark<?= mb_strlen($t['title']) > 12 ? ' tenant-card__wordmark--long' : '' ?>" aria-hidden="true"><?= e($t['title']) ?></span>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <div class="tenant-card__body">
        <h3 class="tenant-card__title"><a class="card__link" href="<?= e($url) ?>"><?= e($t['title']) ?></a></h3>
        <?php if ($full): ?>
            <span class="badge badge--neutral tenant-card__place"><?= e($floor) ?><?php if ($t['place'] !== ''): ?><span class="hide-sm"> · место</span><span class="show-sm"> ·</span> <?= e($t['place']) ?><?php endif; ?></span>
        <?php endif; ?>
        <?php if (!$full && !empty($t['category'])): ?>
            <p class="tenant-card__cat"><?= e($t['category']) ?></p>
        <?php endif; ?>
        <?php if ($full): ?>
            <div class="tenant-card__links">
                <?php if (!empty($t['has_promos'])): ?>
                    <a class="over tenant-card__link" href="<?= e($url) ?>#promos"><?= icon('percent', 'icon-sm') ?>Акции</a>
                <?php endif; ?>
                <?php if ($t['floor'] !== 'park'): ?>
                    <button type="button" class="over tenant-card__link" data-scheme-open data-floor="<?= e($t['floor']) ?>" data-firm="<?= e($t['scheme_id'] ?? '') ?>"
                            data-tenant="<?= e($t['title'] . ' — ' . Tenant::location($t)) ?>">
                        <?php if (!empty($t['scheme_id'])): ?>
                            <?= icon('map-pin', 'icon-sm') ?><span class="hide-sm">Показать на схеме</span><span class="show-sm">На схеме</span>
                        <?php else: ?>
                            <?= icon('map', 'icon-sm') ?>План этажа
                        <?php endif; ?>
                    </button>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <span class="badge <?= $photo ? 'badge--outline' : '' ?> tenant-card__floor"><?= e($floor) ?></span>
        <?php endif; ?>
    </div>
</article>
