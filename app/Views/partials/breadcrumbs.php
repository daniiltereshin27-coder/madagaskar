<?php
/** @var array $items [[название, url], ...] — последний пункт текущая страница */
?>
<nav aria-label="Хлебные крошки">
    <ol class="breadcrumbs">
        <li><a href="/">Главная</a></li>
        <?php foreach ($items as $i => [$name, $href]): ?>
            <?php if ($i === array_key_last($items)): ?>
                <li><span aria-current="page"><?= e($name) ?></span></li>
            <?php else: ?>
                <li><a href="<?= e($href) ?>"><?= e($name) ?></a></li>
            <?php endif; ?>
        <?php endforeach; ?>
    </ol>
</nav>
