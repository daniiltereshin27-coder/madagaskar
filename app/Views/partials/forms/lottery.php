<?php
/**
 * Форма лотереи: ФИО, телефон, номер чека, фото чека, согласие.
 * @var array $event
 */
?>
<form class="form-grid form-grid--2" action="/forms/lottery/" method="post" enctype="multipart/form-data" data-form="lottery" data-goal="form_lottery" novalidate>
    <?= partial('partials/forms/protect') ?>
    <input type="hidden" name="event_id" value="<?= (int) $event['id'] ?>">
    <label class="field span-2">
        <span class="field__label">ФИО</span>
        <input class="input" type="text" name="name" autocomplete="name" required maxlength="150">
    </label>
    <label class="field">
        <span class="field__label">Телефон</span>
        <input class="input" type="tel" name="phone" autocomplete="tel" inputmode="tel" required maxlength="30">
    </label>
    <label class="field">
        <span class="field__label">Номер чека</span>
        <input class="input" type="text" name="receipt" required maxlength="60">
    </label>
    <label class="field span-2 file-field">
        <span class="field__label">Фото чека (JPG, PNG или WebP, до 8 МБ)</span>
        <span class="file-field__box">
            <?= icon('upload') ?>
            <span data-file-name>Выберите файл или перетащите сюда</span>
            <input type="file" name="receipt_photo" accept="image/jpeg,image/png,image/webp" required>
        </span>
    </label>
    <label class="check span-2">
        <input type="checkbox" name="consent" value="1" required>
        <span class="check__box"><?= icon('check') ?></span>
        <span>Согласен на обработку <a href="/privacy/" target="_blank">персональных данных</a> и с правилами розыгрыша</span>
    </label>
    <div class="form-status span-2" role="status" hidden></div>
    <button class="btn btn--lg span-2" type="submit">Записаться</button>
</form>
