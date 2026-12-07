<?php
/**
 * «Арендаторам». Все цифры и тексты — из админки (tenant_page.data).
 * @var array $data @var array $tenants @var array $meta
 */
$tones = ['peach', 'lemon', 'lavender', 'sky', 'mint', 'rose'];
$d = $data + ['stats' => [], 'advantages' => [], 'gallery' => [], 'profiles' => []];
?>
<div class="container">
    <section class="rent-hero">
        <?= picture($d['hero_image'] ?? setting('hero_poster'), '', '100vw', ['class' => 'rent-hero__img', 'loading' => 'eager', 'fetchpriority' => 'high']) ?>
        <div class="rent-hero__content">
            <h1 class="rent-hero__title"><?= typo($meta['h1']) ?></h1>
            <?php if (!empty($d['hero_subtitle'])): ?><p class="rent-hero__subtitle"><?= e($d['hero_subtitle']) ?></p><?php endif; ?>
            <a class="btn btn--lg" href="#rent-form" data-goal="click_rent_button"><?= e($d['hero_button'] ?? 'Заявка на аренду') ?></a>
        </div>
    </section>

    <?php if ($d['stats']): ?>
        <ul class="stats" data-reveal-group>
            <?php foreach ($d['stats'] as $i => $s): ?>
                <li class="stat tone-<?= $tones[$i % 6] ?> reveal">
                    <span class="stat__value"><?= e($s['value']) ?></span>
                    <span class="stat__label"><?= e($s['label']) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>

<?php if ($d['advantages']): ?>
<section class="container section section--sm" aria-labelledby="adv-title">
    <?= partial('partials/section-head', ['title' => 'Преимущества', 'id' => 'adv-title']) ?>
    <ul class="advantages" data-reveal-group>
        <?php foreach ($d['advantages'] as $i => $a): ?>
            <li class="advantage reveal">
                <span class="icon-circle icon-circle--lg tone-<?= $tones[$i % 6] ?>"><?= icon($a['icon'] ?: 'star') ?></span>
                <span class="advantage__title"><?= typo($a['title']) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<?php if ($tenants): ?>
<section class="container section section--sm" aria-labelledby="our-title">
    <?= partial('partials/section-head', ['title' => 'Наши арендаторы', 'id' => 'our-title', 'link' => ['Все магазины', '/shops/']]) ?>
    <ul class="logos" data-reveal-group>
        <?php foreach ($tenants as $t): ?>
            <li class="reveal">
                <a class="logo-tile" href="<?= e(App\Models\Tenant::url($t)) ?>">
                    <?php if ($t['logo'] !== ''): ?>
                        <img src="<?= e($t['logo']) ?>" alt="<?= e($t['title']) ?>" loading="lazy">
                    <?php else: ?>
                        <span class="tenant-card__wordmark"><?= e($t['title']) ?></span>
                    <?php endif; ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<?php if ($d['gallery']): ?>
<section class="container section section--sm" aria-label="Фото ТРЦ">
    <ul class="gallery gallery--wide" data-reveal-group>
        <?php foreach ($d['gallery'] as $i => $img): ?>
            <li class="gallery__item reveal"><?= picture($img, 'ТРЦ «Мадагаскар» — фото ' . ($i + 1), '(min-width: 1024px) 320px, 50vw') ?></li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<section class="container section section--sm rent-bottom" id="rent-form" aria-labelledby="rent-form-title">
    <div class="block">
        <h2 id="rent-form-title">Заявка на аренду</h2>
        <?= partial('partials/forms/rent', ['profiles' => $d['profiles']]) ?>
    </div>
    <aside class="block manager">
        <span class="icon-circle icon-circle--lg tone-peach"><?= icon('user') ?></span>
        <h2 class="h3"><?= e($d['manager_title'] ?? 'Менеджер по аренде') ?></h2>
        <?php $phone = $d['manager_phone'] ?? setting('phone_rent'); $mail = $d['manager_email'] ?? setting('email_rent'); ?>
        <a class="manager__line" href="<?= e(phone_href($phone)) ?>" data-goal="click_phone" data-goal-param="rent"><?= icon('phone') ?><?= e($phone) ?></a>
        <a class="manager__line" href="mailto:<?= e($mail) ?>"><?= icon('mail') ?><?= e($mail) ?></a>
    </aside>
</section>
