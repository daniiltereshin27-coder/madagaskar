<?php
/**
 * «Арендаторам»: первый экран, «О ТРЦ», «Мадагаскар» в цифрах, «Почему выбирают нас», логотипы арендаторов,
 * фото ТРЦ, заявка. Все тексты, цифры и фото — из админки (tenant_page.data).
 * Переменная называется $rent: имя $data занято внутри View (extract с EXTR_SKIP его пропускает).
 * @var array $rent @var array $tenants @var array $meta
 */
$tones = ['peach', 'lemon', 'lavender', 'sky', 'mint', 'rose'];
$d = $rent + ['stats' => [], 'advantages' => [], 'gallery' => [], 'profiles' => [], 'about_images' => []];
?>
<div class="container">
    <section class="rent-hero">
        <?= picture($d['hero_image'] ?? setting('hero_poster'), '', '100vw', ['class' => 'rent-hero__img', 'loading' => 'eager', 'fetchpriority' => 'high']) ?>
        <div class="rent-hero__content">
            <h1 class="rent-hero__title"><?= typo($meta['h1']) ?></h1>
            <?php if (!empty($d['hero_subtitle'])): ?><p class="rent-hero__subtitle"><?= typo($d['hero_subtitle']) ?></p><?php endif; ?>
            <a class="btn btn--lg" href="#rent-form" data-goal="click_rent_button"><?= e($d['hero_button'] ?? 'Заявка на аренду') ?></a>
        </div>
    </section>
</div>

<?php if (!empty($d['about_text'])): ?>
<section class="container section rent-about" aria-labelledby="about-title">
    <div class="rent-about__text reveal">
        <p class="rent-about__kicker"><?= icon('butterfly') ?>О ТРЦ</p>
        <h2 id="about-title"><?= typo($d['about_title'] ?? 'ТРЦ «Мадагаскар»') ?></h2>
        <div class="rent-about__body"><?= typo_html($d['about_text']) ?></div>
        <?php if (!empty($d['about_signature'])): ?><p class="rent-about__sign"><?= typo($d['about_signature']) ?></p><?php endif; ?>
    </div>
    <?php if ($d['about_images']): ?>
        <div class="rent-about__media<?= count($d['about_images']) > 1 ? ' rent-about__media--pair' : '' ?> reveal">
            <?php foreach (array_slice($d['about_images'], 0, 2) as $i => $img): ?>
                <div class="rent-about__photo"><?= picture($img, $i === 0 ? 'Атриум ТРЦ «Мадагаскар»' : 'ТРЦ «Мадагаскар» внутри', '(min-width: 1024px) 560px, 100vw') ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php if ($d['stats']): ?>
<section class="container section section--sm" aria-labelledby="stats-title">
    <?= partial('partials/section-head', ['title' => '«Мадагаскар» в цифрах', 'id' => 'stats-title']) ?>
    <ul class="stats" data-reveal-group>
        <?php foreach ($d['stats'] as $i => $s): ?>
            <li class="stat tone-<?= $tones[$i % 6] ?> reveal">
                <span class="stat__value"><?= e($s['value']) ?></span>
                <span class="stat__label"><?= typo($s['label']) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<?php if ($d['advantages']): ?>
<section class="container section section--sm" aria-labelledby="adv-title">
    <?= partial('partials/section-head', ['title' => 'Почему выбирают нас', 'id' => 'adv-title']) ?>
    <ul class="advantages" data-reveal-group>
        <?php foreach ($d['advantages'] as $i => $a): ?>
            <li class="advantage reveal">
                <span class="icon-circle icon-circle--lg tone-<?= $tones[$i % 6] ?>"><?= icon($a['icon'] ?: 'star') ?></span>
                <div>
                    <h3 class="advantage__title"><?= typo($a['title']) ?></h3>
                    <?php if (!empty($a['text'])): ?><p class="advantage__text"><?= typo($a['text']) ?></p><?php endif; ?>
                </div>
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
<section class="container section section--sm" aria-labelledby="photos-title">
    <?= partial('partials/section-head', ['title' => 'Фото ТРЦ', 'id' => 'photos-title']) ?>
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
