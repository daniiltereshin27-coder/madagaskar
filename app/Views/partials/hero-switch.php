<?php
// На узких экранах сохраняем прежний предпросмотр по прямой ссылке.
$preview = App\Core\Config::get('hero_preview', true) && (isset($_GET['hero']) || isset($_GET['bg']));
$hero = hero_variant();
$source = $hero === 'source';
// Каждая ссылка меняет только своё: бабочка сохраняет фон, фон — бабочку. «Исходник» с фонами не сочетается:
// фон в нём не отмечен, а выбор фона возвращает обычную бабочку.
$groups = [
    'Бабочка' => [hero_variants(), $hero, static fn (string $k): string => '/?hero=' . $k],
    'Фон' => [hero_backgrounds(), $source ? '' : hero_background(), static fn (string $k): string => '/?hero=' . ($source ? 'current' : $hero) . '&bg=' . $k],
];
?>
<div class="preview-switches<?= $preview ? '' : ' preview-switches--desktop' ?>">
    <?php foreach ($groups as $title => [$items, $active, $url]): ?>
        <div class="preview-switch" role="group" aria-label="Вариант первого экрана: <?= e($title) ?>">
            <span class="preview-switch__label"><?= e($title) ?>:</span>
            <?php foreach ($items as $key => [$label]): ?>
                <a href="<?= e($url($key)) ?>" aria-current="<?= $key === $active ? 'true' : 'false' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</div>
