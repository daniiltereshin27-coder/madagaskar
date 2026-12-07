<?php
/**
 * Пагинация с сохранением GET-параметров. Первая страница — без ?page.
 * @var int $total @var int $perPage @var int $page @var string $path
 */
$pages = (int) ceil($total / max(1, $perPage));
if ($pages < 2) {
    return;
}
$link = static function (int $n) use ($path): string {
    $q = $_GET;
    unset($q['page'], $q['PAGEN_1']);
    if ($n > 1) {
        $q['page'] = $n;
    }
    return $path . ($q ? '?' . http_build_query($q) : '');
};
// Окно номеров: 1 … p-1 p p+1 … N
$nums = array_unique(array_filter([1, $page - 1, $page, $page + 1, $pages], static fn ($n) => $n >= 1 && $n <= $pages));
sort($nums);
?>
<nav class="pagination" aria-label="Страницы">
    <?php if ($page > 1): ?>
        <a href="<?= e($link($page - 1)) ?>" rel="prev" aria-label="Предыдущая страница"><?= icon('arrow-left') ?></a>
    <?php endif; ?>
    <?php $prev = 0; foreach ($nums as $n): ?>
        <?php if ($n - $prev > 1): ?><span aria-hidden="true">…</span><?php endif; ?>
        <?php if ($n === $page): ?>
            <span aria-current="page"><?= $n ?></span>
        <?php else: ?>
            <a href="<?= e($link($n)) ?>"><?= $n ?></a>
        <?php endif; ?>
    <?php $prev = $n; endforeach; ?>
    <?php if ($page < $pages): ?>
        <a href="<?= e($link($page + 1)) ?>" rel="next" aria-label="Следующая страница"><?= icon('arrow-right') ?></a>
    <?php endif; ?>
</nav>
