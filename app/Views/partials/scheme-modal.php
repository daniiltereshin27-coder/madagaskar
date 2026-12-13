<?php
/**
 * Окно «Схема ТРЦ» — виджет схемы этажей 2ГИС (тот же, что на текущем сайте; ключ API не нужен).
 * Виджет создаётся при открытии схемы, см. app.js. Если в настройках не задан ID комплекса в 2ГИС —
 * вместо схемы заглушка со ссылкой на 2ГИС.
 * Открывается кнопками [data-scheme-open]; у кнопки можно указать data-floor, data-tenant (подпись над схемой)
 * и data-firm (ID организации в 2ГИС — схема сразу покажет этот магазин).
 */
$complexId = setting('dgis_object_id');
$dgisLink = 'https://2gis.ru/cheboksary/search/' . rawurlencode('ТРЦ Мадагаскар');
?>
<dialog class="modal modal--scheme" id="scheme-modal" aria-labelledby="scheme-title" data-dgis-complex="<?= e($complexId) ?>">
    <div class="modal__box">
        <button type="button" class="modal__close" data-modal-close><?= icon('x', 'icon-lg') ?><span class="visually-hidden">Закрыть</span></button>
        <h2 class="modal__title" id="scheme-title">Схема ТРЦ</h2>
        <?php if ($complexId === ''): ?>
            <div class="tabs-pill scheme__floors" role="tablist" aria-label="Этаж">
                <?php foreach (['1', '2', '3', '4'] as $i => $f): ?>
                    <button type="button" class="chip" role="tab" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>" data-scheme-floor="<?= $f ?>"><?= $f ?> этаж</button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <p class="scheme__tenant" data-scheme-tenant hidden></p>
        <div class="scheme__map<?= $complexId !== '' ? ' scheme__map--widget' : '' ?>" data-scheme-map>
            <div class="scheme__stub">
                <span class="icon-circle icon-circle--lg tone-peach"><?= icon('map') ?></span>
                <?php if ($complexId === ''): ?>
                    <p class="h3" data-scheme-stub-title>1 этаж</p>
                    <p class="muted">Интерактивная схема этажей появится здесь после того, как в настройках сайта будет указан ID комплекса в 2ГИС.</p>
                <?php else: ?>
                    <p class="h3">Загружаем схему…</p>
                    <p class="muted">Если схема не появилась, откройте торговый центр в 2ГИС.</p>
                <?php endif; ?>
                <a class="btn btn--secondary btn--sm" href="<?= e($dgisLink) ?>" target="_blank" rel="noopener">Открыть ТРЦ в 2ГИС <?= icon('external-link', 'icon-sm') ?></a>
            </div>
        </div>
        <p class="scheme__credit text-sm muted">Схема предоставлена 2ГИС · <a class="link-arrow" href="<?= e($dgisLink) ?>" target="_blank" rel="noopener">Открыть в 2ГИС <?= icon('external-link', 'icon-sm') ?></a></p>
    </div>
</dialog>
