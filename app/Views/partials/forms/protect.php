<?php
/** Защита формы: CSRF-токен, honeypot и метка времени (слишком быстрая отправка = бот). */
?>
<?= csrf_field() ?>
<input type="hidden" name="_ts" value="<?= time() ?>">
<input type="hidden" name="_page" value="<?= e(current_path()) ?>">
<div class="hp" aria-hidden="true">
    <label>Не заполняйте это поле <input type="text" name="website_url" tabindex="-1" autocomplete="off"></label>
</div>
