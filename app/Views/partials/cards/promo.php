<?php
/**
 * Карточка акции: картинка 16:10, название, организатор (ссылка на арендатора), даты.
 * @var array $p
 */
use App\Models\Promotion;

$tenantUrl = $p['tenant_slug'] ? '/' . $p['section_code'] . '/' . $p['tenant_slug'] . '/' : '';
?>
<article class="card promo-card reveal">
    <div class="card__media">
        <?= $p['image'] ? picture($p['image'], $p['title'], '(min-width: 1024px) 420px, (min-width: 768px) 50vw, 100vw') : '' ?>
    </div>
    <div class="card__body">
        <h3 class="card__title"><a class="card__link" href="<?= e(Promotion::url($p)) ?>"><?= typo($p['title']) ?></a></h3>
        <?php if ($tenantUrl): ?>
            <a class="over promo-card__org" href="<?= e($tenantUrl) ?>"><?= e($p['tenant_title']) ?><?= icon('chevron-right', 'icon-sm') ?></a>
        <?php else: ?>
            <span class="promo-card__org">ТРЦ «Мадагаскар»</span>
        <?php endif; ?>
        <span class="date-chip"><?= icon('calendar-days', 'icon-sm') ?><?= e(ru_date_range($p['date_from'], $p['date_to'])) ?></span>
    </div>
</article>
