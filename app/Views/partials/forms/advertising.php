<?php
/**
 * Форма «Заявка на рекламу»: имя, телефон, компания, формат рекламы, комментарий.
 * Список форматов — из «Рекламных форматов» в админке; «Подробнее» в карточке формата выбирает его здесь (app.js).
 * @var array $formats
 */
?>
<form class="form-grid form-grid--2 adv-form" action="/forms/advertising/" method="post" data-form="advertising" data-goal="form_advertising" novalidate>
    <?= partial('partials/forms/protect') ?>
    <label class="field">
        <span class="visually-hidden">Имя</span>
        <input class="input" type="text" name="name" placeholder="Имя" autocomplete="name" required maxlength="100">
    </label>
    <label class="field">
        <span class="visually-hidden">Телефон</span>
        <input class="input" type="tel" name="phone" placeholder="Телефон" autocomplete="tel" inputmode="tel" required maxlength="30">
    </label>
    <label class="field">
        <span class="visually-hidden">Компания</span>
        <input class="input" type="text" name="company" placeholder="Компания" autocomplete="organization" maxlength="150">
    </label>
    <label class="field">
        <span class="visually-hidden">Формат рекламы</span>
        <select class="select" name="format" data-adv-format-select>
            <option value="" selected>Формат рекламы</option>
            <?php foreach ($formats as $f): ?><option><?= e($f) ?></option><?php endforeach; ?>
            <option>Другое / пока не знаю</option>
        </select>
    </label>
    <label class="field span-2">
        <span class="visually-hidden">Комментарий</span>
        <textarea class="textarea" name="comment" placeholder="Комментарий: даты, бюджет, пожелания" rows="4" maxlength="2000"></textarea>
    </label>
    <label class="check span-2">
        <input type="checkbox" name="consent" value="1" required>
        <span class="check__box"><?= icon('check') ?></span>
        <span>Согласен на обработку <a href="/privacy/" target="_blank">персональных данных</a></span>
    </label>
    <div class="form-status span-2" role="status" hidden></div>
    <button class="btn btn--lg btn--block span-2" type="submit">Отправить</button>
</form>
