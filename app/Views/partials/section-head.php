<?php
/**
 * Заголовок секции с бабочкой и ссылкой справа.
 * @var string $title
 * @var string|null $id      id заголовка (для aria-labelledby)
 * @var string|null $link    [текст, url, внешняя?]
 * @var string|null $tag     h2 по умолчанию
 * @var bool|null   $typography  сохранять короткие предлоги со следующим словом
 * @var bool|null   $reveal  появляться при прокрутке (класс reveal)
 */
$tag = $tag ?? 'h2';
$link = $link ?? null;
?>
<div class="section-head<?= !empty($reveal) ? ' reveal' : '' ?>">
    <<?= $tag ?> class="section-title"<?= !empty($id) ? ' id="' . e($id) . '"' : '' ?>><?= icon('butterfly') ?><?= !empty($typography) ? typo($title) : e($title) ?></<?= $tag ?>>
    <?php if ($link): ?>
        <a class="link-arrow" href="<?= e($link[1]) ?>"<?= !empty($link[2]) ? ' target="_blank" rel="noopener"' . (!empty($link[3]) ? ' data-goal="' . e($link[3]) . '"' : '') : '' ?>>
            <?= e($link[0]) ?><?= icon(!empty($link[2]) ? 'arrow-up-right' : 'arrow-right') ?>
        </a>
    <?php endif; ?>
</div>
