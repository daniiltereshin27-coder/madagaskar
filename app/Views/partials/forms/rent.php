<?php
/**
 * Форма «Заявка на аренду»: имя, телефон, компания, профиль бизнеса, площадь.
 * @var array $profiles
 */
$profiles = $profiles ?: ['Одежда и обувь', 'Еда и напитки', 'Развлечения', 'Услуги', 'Другое'];
?>
<form class="form-grid form-grid--2 rent-form" action="/forms/rent/" method="post" data-form="rent" data-goal="form_rent" novalidate>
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
        <span class="visually-hidden">Профиль бизнеса</span>
        <select class="select" name="profile" required>
            <option value="" disabled selected>Профиль бизнеса</option>
            <?php foreach ($profiles as $p): ?><option><?= e($p) ?></option><?php endforeach; ?>
        </select>
    </label>
    <label class="field span-2">
        <span class="visually-hidden">Нужная площадь</span>
        <input class="input" type="text" name="area" placeholder="Нужная площадь, м²" maxlength="50">
    </label>
    <label class="check span-2">
        <input type="checkbox" name="consent" value="1" required>
        <span class="check__box"><?= icon('check') ?></span>
        <span>Согласен на обработку <a href="/privacy/" target="_blank">персональных данных</a></span>
    </label>
    <div class="form-status span-2" role="status" hidden></div>
    <button class="btn btn--lg btn--block span-2" type="submit">Отправить</button>
</form>
