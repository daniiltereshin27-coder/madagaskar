<?php
/**
 * Карточка арендатора.
 * @var array $tenant @var array $section @var array $promos @var array $similar @var bool $similarRelated @var array $meta
 */
use App\Models\Section;

$t = $tenant;
$floor = Section::floorLabel((string) $t['floor']);
$days = ['mon' => 'Пн', 'tue' => 'Вт', 'wed' => 'Ср', 'thu' => 'Чт', 'fri' => 'Пт', 'sat' => 'Сб', 'sun' => 'Вс'];
$hours = array_filter(array_intersect_key($t['hours'], $days));
$sameHours = $hours && count(array_unique($hours)) === 1 && count($hours) === 7;
$site = $t['website'];
$siteHref = $site !== '' && !preg_match('~^https?://~', $site) ? 'https://' . $site : $site;
$socialNames = ['vk' => 'ВКонтакте', 'telegram' => 'Telegram', 'tg' => 'Telegram', 'max' => 'MAX', 'dzen' => 'Дзен'];
$gallery = array_values(array_unique(array_filter(array_merge([$t['photo']], array_column($t['images'], 'image')))));
?>
<div class="container page-head">
    <?= partial('partials/breadcrumbs', ['items' => $meta['breadcrumbs']]) ?>
    <h1><?= typo($meta['h1']) ?></h1>
    <div class="chips-row">
        <span class="chip is-active chip--static"><?= e($floor) ?><?= $t['place'] !== '' ? ' · место ' . e($t['place']) : '' ?></span>
        <?php if ($t['floor'] !== 'park'): ?>
            <button type="button" class="chip" data-scheme-open data-floor="<?= e($t['floor']) ?>" data-firm="<?= e($t['scheme_id'] ?? '') ?>" data-tenant="<?= e($t['title'] . ' — ' . App\Models\Tenant::location($t)) ?>">
                <?php if (!empty($t['scheme_id'])): ?>
                    <?= icon('map-pin') ?>Посмотреть на карте ТРЦ
                <?php else: ?>
                    <?= icon('map') ?>Посмотреть план этажа
                <?php endif; ?>
            </button>
        <?php endif; ?>
        <?php if ($promos): ?>
            <a class="chip" href="#promos"><?= icon('percent') ?>Акции</a>
        <?php endif; ?>
    </div>
</div>

<div class="container tenant-top">
    <div class="tenant-gallery<?= count($gallery) > 1 ? ' tenant-gallery--multi' : '' ?>">
        <?php if ($gallery): ?>
            <?php foreach ($gallery as $i => $img): ?>
                <div class="tenant-gallery__item"><?= picture($img, $t['title'] . ($i ? ' — фото ' . ($i + 1) : ''), '(min-width: 1024px) 860px, (min-width: 768px) calc(100vw - 48px), calc(100vw - 32px)', $i === 0 ? ['loading' => 'eager', 'fetchpriority' => 'high'] : []) ?></div>
            <?php endforeach; ?>
        <?php else: ?>
            <?php /* фото ещё не загружено — показываем интерьер ТРЦ, чтобы не дублировать название из блока контактов */ ?>
            <div class="tenant-gallery__item tenant-gallery__empty"><?= picture(setting('hero_poster'), 'ТРЦ «Мадагаскар»', '(min-width: 1024px) 860px, (min-width: 768px) calc(100vw - 48px), calc(100vw - 32px)', ['loading' => 'eager']) ?></div>
        <?php endif; ?>
    </div>

    <aside class="tenant-info block" aria-label="Контакты">
        <div class="tenant-info__logo">
            <?php if ($t['logo'] !== ''): ?>
                <img src="<?= e($t['logo']) ?>" alt="Логотип <?= e($t['title']) ?>">
            <?php else: ?>
                <span class="tenant-card__wordmark"><?= e($t['title']) ?></span>
            <?php endif; ?>
        </div>
        <dl class="tenant-info__list">
            <?php if ($t['phone'] !== ''): ?>
                <div class="tenant-info__row"><?= icon('phone') ?><div><dt>Телефон</dt><dd><a href="<?= e(phone_href($t['phone'])) ?>" data-goal="click_phone" data-goal-param="tenant"><?= e($t['phone']) ?></a></dd></div></div>
            <?php endif; ?>
            <div class="tenant-info__row"><?= icon('clock') ?><div><dt>Время работы</dt><dd>
                <?php if (!$hours): ?>
                    по режиму ТРЦ: <?= e(setting('hours_open')) ?>–<?= e(setting('hours_close')) ?>
                <?php elseif ($sameHours): ?>
                    ежедневно <?= e(reset($hours)) ?>
                <?php else: ?>
                    <table class="hours"><?php foreach ($days as $k => $d): ?><tr><th scope="row"><?= $d ?></th><td><?= e($hours[$k] ?? 'выходной') ?></td></tr><?php endforeach; ?></table>
                <?php endif; ?>
            </dd></div></div>
            <?php if ($site !== ''): ?>
                <div class="tenant-info__row"><?= icon('link') ?><div><dt>Сайт</dt><dd><a href="<?= e($siteHref) ?>" target="_blank" rel="noopener nofollow"><?= e(preg_replace('~^https?://(www\.)?|/$~', '', $site)) ?></a></dd></div></div>
            <?php endif; ?>
        </dl>
        <?php if ($t['socials']): ?>
            <ul class="socials socials--lg tenant-info__socials">
                <?php foreach ($t['socials'] as $code => $url): ?>
                    <?php $code = $code === 'tg' ? 'telegram' : $code; ?>
                    <li><a class="social social--<?= e($code) ?>" href="<?= e($url) ?>" target="_blank" rel="noopener nofollow" aria-label="<?= e($socialNames[$code] ?? $code) ?>"><?= icon(in_array($code, ['vk', 'telegram', 'max', 'dzen'], true) ? $code : 'link') ?></a></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </aside>
</div>

<?php if (trim(strip_tags((string) $t['description'])) !== ''): ?>
<section class="container section section--sm" aria-labelledby="about-title">
    <h2 id="about-title">Описание</h2>
    <div class="prose prose--wide"><?= $t['description'] ?></div>
</section>
<?php endif; ?>

<?php if ($promos): ?>
<section class="container section section--sm" id="promos" aria-labelledby="promos-title">
    <?= partial('partials/section-head', ['title' => 'Акции ' . $t['title'], 'id' => 'promos-title']) ?>
    <div class="grid grid-3" data-reveal-group>
        <?php foreach ($promos as $p): ?><?= partial('partials/cards/promo', ['p' => $p]) ?><?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php if ($similar): ?>
<section class="container section section--sm" aria-labelledby="similar-title">
    <?php
    // Нет ни одного с общей категорией — «Похожие магазины» → «Другие магазины»
    $similarTitle = $section['similar_label'] ?: 'Похожие';
    if (empty($similarRelated)) {
        $similarTitle = preg_replace('/^Похожие/u', 'Другие', $similarTitle);
    }
    ?>
    <?= partial('partials/section-head', ['title' => $similarTitle, 'id' => 'similar-title', 'link' => [$section['all_label'] ?: 'Смотреть все', '/' . $section['code'] . '/']]) ?>
    <div class="grid catalog-grid" data-reveal-group>
        <?php foreach ($similar as $s): ?><?= partial('partials/cards/tenant', ['t' => $s, 'photo' => true]) ?><?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
