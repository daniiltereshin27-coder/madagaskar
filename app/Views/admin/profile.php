<?php
/** Свой профиль: имя и смена пароля. @var array $user @var array $errors */
?>
<?php if ($errors): ?>
    <div class="adm-alert adm-alert--error" role="alert"><?= icon('info') ?><?= e(implode(' ', $errors)) ?></div>
<?php endif; ?>
<form class="adm-form" method="post" action="/admin/profile/">
    <?= csrf_field() ?>
    <fieldset class="adm-card adm-fieldset adm-narrow">
        <legend class="adm-h2">Профиль</legend>
        <div class="adm-fields">
            <p class="adm-col-full muted"><?= e($user['email']) ?> · <?= $user['role'] === 'admin' ? 'Администратор' : 'Контент-менеджер' ?></p>
            <label class="adm-field adm-col-full"><span class="adm-label">Имя</span><input class="adm-input" type="text" name="name" value="<?= e($user['name']) ?>" autocomplete="name"></label>
            <label class="adm-field adm-col-full"><span class="adm-label">Текущий пароль</span><input class="adm-input" type="password" name="current" autocomplete="current-password" required></label>
            <label class="adm-field adm-col-half"><span class="adm-label">Новый пароль</span><input class="adm-input" type="password" name="password" minlength="10" autocomplete="new-password" required></label>
            <label class="adm-field adm-col-half"><span class="adm-label">Ещё раз</span><input class="adm-input" type="password" name="password2" minlength="10" autocomplete="new-password" required></label>
            <span class="adm-help adm-col-full">Не короче 10 символов.</span>
        </div>
    </fieldset>
    <div class="adm-savebar"><button class="adm-btn adm-btn--primary" type="submit"><?= icon('check') ?>Сменить пароль</button></div>
</form>
