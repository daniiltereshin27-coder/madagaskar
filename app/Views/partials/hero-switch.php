<?php
// На узких экранах сохраняем прежний предпросмотр по прямой ссылке.
$preview = App\Core\Config::get('hero_preview', true) && isset($_GET['hero']);
$active = hero_variant();
$groups = [];
foreach (hero_variants() as $key => $v) {
    $groups[$v[2] ?? 'Бабочка'][$key] = $v[0];
}
?>
<div class="preview-switches<?= $preview ? '' : ' preview-switches--desktop' ?>">
    <?php foreach ($groups as $title => $items): ?>
        <div class="preview-switch" role="group" aria-label="Вариант первого экрана: <?= e($title) ?>">
            <span class="preview-switch__label"><?= e($title) ?>:</span>
            <?php foreach ($items as $key => $label): ?>
                <a href="/?hero=<?= e($key) ?>" aria-current="<?= $key === $active ? 'true' : 'false' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</div>
