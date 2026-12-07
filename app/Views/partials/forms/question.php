<?php
/** Форма «Задайте нам вопрос» (футер — в окне, контакты — на странице). */
$uid = $uid ?? 'q';
?>
<form class="form-grid" action="/forms/question/" method="post" data-form="question" data-goal="form_question" novalidate>
    <?= partial('partials/forms/protect') ?>
    <label class="field">
        <span class="field__label">Имя</span>
        <input class="input" type="text" name="name" autocomplete="name" required maxlength="100">
    </label>
    <label class="field">
        <span class="field__label">Телефон или e-mail</span>
        <input class="input" type="text" name="contact" autocomplete="email" required maxlength="150">
    </label>
    <label class="field">
        <span class="field__label">Вопрос</span>
        <textarea class="textarea" name="message" required maxlength="2000"></textarea>
    </label>
    <label class="check">
        <input type="checkbox" name="consent" value="1" required>
        <span class="check__box"><?= icon('check') ?></span>
        <span>Согласен на обработку персональных данных в соответствии с <a href="/privacy/" target="_blank">политикой</a></span>
    </label>
    <div class="form-status" role="status" hidden></div>
    <button class="btn" type="submit">Отправить вопрос</button>
</form>
