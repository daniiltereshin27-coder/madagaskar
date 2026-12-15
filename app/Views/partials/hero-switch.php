<?php
// На узких экранах сохраняем прежний предпросмотр по прямой ссылке.
$preview = App\Core\Config::get('hero_preview', true) && isset($_GET['hero']);
$active = hero_variant();
?>
<div class="preview-switch<?= $preview ? '' : ' preview-switch--desktop' ?>" role="group" aria-label="Вариант первого экрана">
    <span class="preview-switch__label">Бабочка:</span>
    <?php foreach (hero_variants() as $key => [$label]): ?>
        <a href="/?hero=<?= e($key) ?>" aria-current="<?= $key === $active ? 'true' : 'false' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</div>
