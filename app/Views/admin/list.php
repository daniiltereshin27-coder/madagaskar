<?php
/**
 * Список записей раздела. @var array $res @var array $rows @var string $q @var array $filters
 * @var int $total @var int $page @var int $pages
 */
$base = '/admin/' . $res['name'] . '/';
// В «Добавить» передаём выбранный фильтр (баннер карусели, карточка «Детям», раздел арендатора)
$mainCol = 0;
foreach ($res['columns'] as $i => [$l]) { if ($l !== '') { $mainCol = $i; break; } }
$newQuery = array_filter(['place' => $filters['place'] ?? null, 'type' => $filters['type'] ?? null, 'section_id' => $filters['section'] ?? null]);
$qs = static fn (array $over) => '?' . http_build_query(array_filter(array_merge(['q' => $q] + $filters, $over), static fn ($v) => $v !== '' && $v !== null));
?>
<div class="adm-toolbar">
    <form class="adm-filters" method="get" action="<?= e($base) ?>">
        <?php if (!empty($res['search'])): ?>
            <label class="adm-search">
                <?= icon('search') ?>
                <input class="adm-input" type="search" name="q" value="<?= e($q) ?>" placeholder="Поиск" aria-label="Поиск">
            </label>
        <?php endif; ?>
        <?php foreach ($res['filters'] ?? [] as $key => $f): ?>
            <select class="adm-input adm-select" name="<?= e($key) ?>" aria-label="<?= e($f['label']) ?>" data-autosubmit>
                <option value=""><?= e($f['label']) ?>: все</option>
                <?php foreach (($f['options'])() as $v => $l): ?>
                    <option value="<?= e($v) ?>"<?= ($filters[$key] ?? '') === (string) $v ? ' selected' : '' ?>><?= e($l) ?></option>
                <?php endforeach; ?>
            </select>
        <?php endforeach; ?>
        <?php if (!empty($res['search']) || !empty($res['filters'])): ?>
            <button class="adm-btn" type="submit">Найти</button>
            <?php if ($q !== '' || $filters): ?><a class="adm-link" href="<?= e($base) ?>">Сбросить</a><?php endif; ?>
        <?php endif; ?>
    </form>
    <?php if (($res['create'] ?? true) !== false): ?>
        <a class="adm-btn adm-btn--primary" href="<?= e($base . 'new/' . ($newQuery ? '?' . http_build_query($newQuery) : '')) ?>"><?= icon('sparkles') ?>Добавить <?= e($res['one']) ?></a>
    <?php endif; ?>
</div>

<div class="adm-card adm-card--flush">
    <?php if (!$rows): ?>
        <p class="adm-empty"><?= $q !== '' || $filters ? 'Ничего не нашлось.' : 'Здесь пока пусто.' ?></p>
    <?php else: ?>
        <table class="adm-table">
            <thead><tr>
                <?php foreach ($res['columns'] as [$label]): ?><th scope="col"><?= e($label) ?></th><?php endforeach; ?>
                <th scope="col"><span class="visually-hidden">Действия</span></th>
            </tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <?php $edit = $base . (int) $r['id'] . '/'; ?>
                <tr data-href="<?= e($edit) ?>">
                    <?php foreach ($res['columns'] as $i => [$label, $fn]): ?>
                        <td<?= $label === '' ? ' class="adm-table__thumb"' : ($i === $mainCol ? ' class="adm-table__maincell"' : ' data-label="' . e($label) . '"') ?>><?= $i === $mainCol ? '<a class="adm-table__main" href="' . e($edit) . '">' . $fn($r) . '</a>' : $fn($r) ?></td>
                    <?php endforeach; ?>
                    <td class="adm-table__actions">
                        <?php if (isset($res['url']) && ($u = ($res['url'])($r))): ?>
                            <a class="adm-icon-btn" href="<?= e($u) ?>" target="_blank" rel="noopener" title="Открыть на сайте"><?= icon('external-link', '', 'Открыть на сайте') ?></a>
                        <?php endif; ?>
                        <a class="adm-icon-btn" href="<?= e($edit) ?>" title="Изменить"><?= icon('arrow-right', '', 'Изменить') ?></a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<div class="adm-pager">
    <span class="muted">Всего: <?= $total ?></span>
    <?php if ($pages > 1): ?>
        <nav class="adm-pager__pages" aria-label="Страницы">
            <?php for ($i = 1; $i <= $pages; $i++): ?>
                <?php if ($i === $page): ?><span class="is-active" aria-current="page"><?= $i ?></span>
                <?php else: ?><a href="<?= e($base . $qs(['page' => $i > 1 ? $i : null])) ?>"><?= $i ?></a><?php endif; ?>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
</div>
