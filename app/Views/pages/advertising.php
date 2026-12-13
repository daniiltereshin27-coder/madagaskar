<?php
/**
 * «Реклама в ТРЦ»: первый экран, аудитория в цифрах, рекламные форматы, «Почему у нас», «Как это работает»,
 * заявка + менеджер + медиакит. Тексты — из админки (adv_page.data), форматы — из adv_formats.
 * Переменная называется $adv: имя $data занято внутри View.
 * @var array $adv @var array $formats @var array|null $kit @var array $meta
 */
$tones = ['peach', 'lemon', 'lavender', 'mint', 'rose', 'sky'];
$d = $adv + ['stats' => [], 'why' => [], 'steps' => []];
$kitTitle = ($d['mediakit_title'] ?? '') ?: 'Медиакит ТРЦ';
?>
<div class="container adv-top">
    <?= partial('partials/breadcrumbs', ['items' => $meta['breadcrumbs']]) ?>
    <section class="rent-hero adv-hero">
        <?= picture(($d['hero_image'] ?? '') ?: '/assets/img/adv/adv-hero', '', '100vw', ['class' => 'rent-hero__img', 'loading' => 'eager', 'fetchpriority' => 'high']) ?>
        <div class="rent-hero__content">
            <h1 class="rent-hero__title"><?= typo($meta['h1']) ?></h1>
            <?php if (!empty($d['hero_subtitle'])): ?><p class="rent-hero__subtitle"><?= typo($d['hero_subtitle']) ?></p><?php endif; ?>
            <div class="adv-hero__buttons">
                <a class="btn btn--lg" href="#adv-form"><?= e(($d['hero_button'] ?? '') ?: 'Оставить заявку') ?></a>
                <?php if ($kit): ?>
                    <a class="btn btn--lg btn--secondary" href="<?= e($kit['url']) ?>" download target="_blank" rel="noopener" data-goal="download_mediakit" data-goal-param="hero"><?= e(($d['hero_button_kit'] ?? '') ?: 'Скачать медиакит') ?></a>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>

<?php if ($d['stats']): ?>
<section class="container section section--sm" aria-labelledby="audience-title">
    <?= partial('partials/section-head', ['title' => ($d['stats_title'] ?? '') ?: 'Аудитория ТРЦ в цифрах', 'id' => 'audience-title']) ?>
    <ul class="stats stats--3 stats--center" data-reveal-group>
        <?php foreach ($d['stats'] as $i => $s): ?>
            <li class="stat tone-<?= $tones[$i % 6] ?> reveal">
                <span class="stat__value"><?= e($s['value']) ?></span>
                <span class="stat__label"><?= typo($s['label']) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php if (!empty($d['stats_note'])): ?><p class="adv-note reveal"><?= typo($d['stats_note']) ?></p><?php endif; ?>
</section>
<?php endif; ?>

<?php if ($formats): ?>
<section class="container section section--sm" aria-labelledby="formats-title">
    <?= partial('partials/section-head', ['title' => ($d['formats_title'] ?? '') ?: 'Рекламные форматы', 'id' => 'formats-title']) ?>
    <ul class="adv-formats" data-reveal-group>
        <?php foreach ($formats as $f): ?>
            <li class="adv-format reveal">
                <div class="adv-format__photo">
                    <?php if ($f['image'] !== ''): ?><?= picture($f['image'], $f['title'], '(min-width: 1024px) 420px, (min-width: 640px) 50vw, 100vw') ?><?php endif; ?>
                </div>
                <div class="adv-format__body">
                    <h3 class="adv-format__title"><?= typo($f['title']) ?></h3>
                    <?php if ($f['text'] !== ''): ?><p class="adv-format__text"><?= typo($f['text']) ?></p><?php endif; ?>
                    <a class="link-arrow adv-format__more" href="#adv-form" data-adv-format="<?= e($f['title']) ?>">Подробнее<?= icon('arrow-right') ?></a>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<?php if ($d['why']): ?>
<section class="container section section--sm" aria-labelledby="why-title">
    <?= partial('partials/section-head', ['title' => ($d['why_title'] ?? '') ?: 'Почему у нас', 'id' => 'why-title']) ?>
    <ul class="advantages advantages--stack" data-reveal-group>
        <?php foreach ($d['why'] as $i => $a): ?>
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

<?php if ($d['steps']): ?>
<section class="container section section--sm" aria-labelledby="steps-title">
    <?= partial('partials/section-head', ['title' => ($d['steps_title'] ?? '') ?: 'Как это работает', 'id' => 'steps-title']) ?>
    <ol class="steps" data-reveal-group>
        <?php foreach ($d['steps'] as $i => $s): ?>
            <li class="step reveal">
                <span class="step__num" aria-hidden="true"><?= sprintf('%02d', $i + 1) ?></span>
                <div>
                    <h3 class="step__title"><?= typo($s['title']) ?></h3>
                    <?php if (!empty($s['text'])): ?><p class="step__text"><?= typo($s['text']) ?></p><?php endif; ?>
                </div>
            </li>
        <?php endforeach; ?>
    </ol>
</section>
<?php endif; ?>

<section class="container section section--sm rent-bottom" id="adv-form" aria-labelledby="adv-form-title">
    <div class="block">
        <h2 id="adv-form-title"><?= e(($d['form_title'] ?? '') ?: 'Заявка на рекламу') ?></h2>
        <?= partial('partials/forms/advertising', ['formats' => array_column($formats, 'title')]) ?>
    </div>
    <div class="adv-aside">
        <aside class="block manager">
            <span class="icon-circle icon-circle--lg tone-peach"><?= icon('user') ?></span>
            <h2 class="h3"><?= e(($d['manager_title'] ?? '') ?: 'Менеджер по рекламе') ?></h2>
            <?php $phone = ($d['manager_phone'] ?? '') ?: setting('phone_main'); $mail = ($d['manager_email'] ?? '') ?: setting('email'); ?>
            <?php if ($phone !== ''): ?><a class="manager__line" href="<?= e(phone_href($phone)) ?>" data-goal="click_phone" data-goal-param="advertising"><?= icon('phone') ?><?= e($phone) ?></a><?php endif; ?>
            <?php if ($mail !== ''): ?><a class="manager__line" href="mailto:<?= e($mail) ?>" data-goal="click_email" data-goal-param="advertising"><?= icon('mail') ?><?= e($mail) ?></a><?php endif; ?>
        </aside>
        <?php if ($kit): ?>
            <aside class="block kit" aria-label="<?= e($kitTitle) ?>">
                <div class="kit__head">
                    <span class="kit__icon"><?= icon('file-text') ?></span>
                    <div>
                        <h2 class="h3"><?= e($kitTitle) ?></h2>
                        <p class="kit__meta"><?= e($kit['ext'] . ', ' . $kit['size']) ?></p>
                    </div>
                </div>
                <a class="btn btn--secondary btn--block" href="<?= e($kit['url']) ?>" download target="_blank" rel="noopener" data-goal="download_mediakit" data-goal-param="card">Скачать</a>
            </aside>
        <?php endif; ?>
    </div>
</section>
