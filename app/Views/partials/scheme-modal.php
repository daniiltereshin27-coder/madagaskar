<?php
/**
 * Окно «Схема ТРЦ». Если в настройках заданы ключ и id объекта 2ГИС — внутри грузится карта MapGL
 * со схемой этажей (только при первом открытии окна). Без ключа — заглушка со ссылкой на 2ГИС.
 * Открывается кнопками [data-scheme-open], у кнопки можно указать data-floor и data-tenant.
 */
$key = setting('dgis_key');
$objectId = setting('dgis_object_id');
$dgisLink = $objectId !== ''
    ? 'https://2gis.ru/cheboksary/firm/' . rawurlencode($objectId)
    : 'https://2gis.ru/cheboksary/search/' . rawurlencode('ТРЦ Мадагаскар');
?>
<dialog class="modal modal--scheme" id="scheme-modal" aria-labelledby="scheme-title"
        data-dgis-key="<?= e($key) ?>" data-dgis-object="<?= e($objectId) ?>"
        data-lat="<?= e(setting('geo_lat')) ?>" data-lon="<?= e(setting('geo_lon')) ?>">
    <div class="modal__box">
        <button type="button" class="modal__close" data-modal-close><?= icon('x', 'icon-lg') ?><span class="visually-hidden">Закрыть</span></button>
        <h2 class="modal__title" id="scheme-title">Схема ТРЦ</h2>
        <div class="tabs-pill scheme__floors" role="tablist" aria-label="Этаж">
            <?php foreach (['1', '2', '3', '4'] as $i => $f): ?>
                <button type="button" class="chip" role="tab" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>" data-scheme-floor="<?= $f ?>"><?= $f ?> этаж</button>
            <?php endforeach; ?>
        </div>
        <p class="scheme__tenant" data-scheme-tenant hidden></p>
        <div class="scheme__map" data-scheme-map>
            <div class="scheme__stub">
                <span class="icon-circle icon-circle--lg tone-peach"><?= icon('map') ?></span>
                <p class="h3" data-scheme-stub-title>1 этаж</p>
                <p class="muted">Интерактивная схема этажей откроется здесь после подключения ключа 2ГИС в настройках сайта.</p>
                <a class="btn btn--secondary btn--sm" href="<?= e($dgisLink) ?>" target="_blank" rel="noopener">Открыть ТРЦ в 2ГИС <?= icon('external-link', 'icon-sm') ?></a>
            </div>
        </div>
        <p class="scheme__credit text-sm muted">Схема предоставлена 2ГИС</p>
    </div>
</dialog>
