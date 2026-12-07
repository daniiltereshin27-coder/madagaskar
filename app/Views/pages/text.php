<?php
/**
 * Текстовая страница из админки (политика и т.п.).
 * @var array $page @var array $meta
 */
?>
<div class="container page-head">
    <?= partial('partials/breadcrumbs', ['items' => $meta['breadcrumbs']]) ?>
    <h1><?= typo($meta['h1']) ?></h1>
</div>
<div class="container">
    <article class="block text-page">
        <div class="prose"><?= $page['body'] ?></div>
        <?php if (!empty($page['updated_at'])): ?>
            <p class="text-sm muted text-page__date">Редакция от <?= e(ru_date($page['updated_at'], true)) ?></p>
        <?php endif; ?>
    </article>
</div>
