<?php
/**
 * Временный переключатель вариантов первого экрана главной: бабочка «как сейчас», фиолетовая, в цветах логотипа
 * и исходный ролик с текущего сайта. Выбор запоминается в cookie, ссылка с ?hero=violet|logo|source|current
 * сразу открывает нужный. Отключается в config/config.php: 'hero_preview' => false. После выбора — удалить.
 */
$active = hero_variant();
?>
<div class="preview-switch" role="group" aria-label="Вариант первого экрана">
    <span class="preview-switch__label">Бабочка:</span>
    <?php foreach (hero_variants() as $key => [$label]): ?>
        <a href="/?hero=<?= e($key) ?>" aria-current="<?= $key === $active ? 'true' : 'false' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</div>
