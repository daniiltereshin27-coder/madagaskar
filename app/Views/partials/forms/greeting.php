<?php
/** Форма «Видеопоздравление»: имя, телефон, дата показа, комментарий, согласие. */
?>
<form class="form-grid form-grid--2" action="/forms/greeting/" method="post" data-form="greeting" data-goal="form_video_greeting" novalidate>
    <?= partial('partials/forms/protect') ?>
    <label class="field field--icon is-pill">
        <span class="visually-hidden">Ваше имя</span>
        <input class="input input--pill" type="text" name="name" placeholder="Ваше имя" autocomplete="name" required maxlength="100">
        <?= icon('user') ?>
    </label>
    <label class="field field--icon is-pill">
        <span class="visually-hidden">Телефон</span>
        <input class="input input--pill" type="tel" name="phone" placeholder="Телефон" autocomplete="tel" required maxlength="30" inputmode="tel">
        <?= icon('phone') ?>
    </label>
    <label class="field span-2">
        <span class="field__label">Дата показа</span>
        <input class="input input--pill" type="date" name="date" required min="<?= date('Y-m-d', strtotime('+1 day')) ?>">
    </label>
    <label class="field span-2">
        <span class="visually-hidden">Комментарий</span>
        <textarea class="textarea" name="comment" placeholder="Кого и с чем поздравляем? Пожелания к ролику" maxlength="1000" rows="3"></textarea>
    </label>
    <label class="check span-2">
        <input type="checkbox" name="consent" value="1" required>
        <span class="check__box"><?= icon('check') ?></span>
        <span>Согласен на обработку <a href="/privacy/" target="_blank">персональных данных</a></span>
    </label>
    <div class="form-status span-2" role="status" hidden></div>
    <button class="btn btn--lg btn--block span-2" type="submit">Оставить заявку</button>
</form>
