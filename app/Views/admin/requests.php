<?php
/**
 * Заявки со всех форм. @var array $rows @var string $type @var string $status @var array $counts
 * @var int $total @var int $page @var int $pages
 */
$types = App\Admin\Controller::REQUEST_TYPES;
$link = static fn (array $q) => '/admin/requests/' . (($q = array_filter($q)) ? '?' . http_build_query($q) : '');
$summary = static function (string $t, array $d): string {
    return match ($t) {
        'subscribe' => $d['email'] ?? '',
        'rent'      => trim(($d['company'] ?? '') . ' · ' . ($d['profile'] ?? '') . (isset($d['area']) && $d['area'] !== '' ? ' · ' . $d['area'] . ' м²' : ''), ' ·'),
        'lottery'   => 'Чек ' . ($d['receipt'] ?? '—'),
        default     => \App\Core\Str::limit((string) ($d['message'] ?? $d['comment'] ?? ''), 90),
    };
};
?>
<div class="adm-tabs" role="navigation" aria-label="Тип заявки">
    <a class="adm-tab<?= $type === '' ? ' is-active' : '' ?>" href="<?= e($link(['status' => $status])) ?>">Все</a>
    <?php foreach ($types as $k => $l): ?>
        <a class="adm-tab<?= $type === $k ? ' is-active' : '' ?>" href="<?= e($link(['type' => $k, 'status' => $status])) ?>"><?= e($l) ?><?php if (!empty($counts[$k])): ?><span class="adm-badge"><?= (int) $counts[$k] ?></span><?php endif; ?></a>
    <?php endforeach; ?>
</div>
<div class="adm-toolbar">
    <div class="adm-seg" role="group" aria-label="Статус">
        <a class="<?= $status === '' ? 'is-active' : '' ?>" href="<?= e($link(['type' => $type])) ?>">Все</a>
        <a class="<?= $status === 'new' ? 'is-active' : '' ?>" href="<?= e($link(['type' => $type, 'status' => 'new'])) ?>">Новые</a>
        <a class="<?= $status === 'done' ? 'is-active' : '' ?>" href="<?= e($link(['type' => $type, 'status' => 'done'])) ?>">Обработанные</a>
    </div>
    <span class="adm-help">Уведомления о заявках приходят на <?= e(setting('email_requests')) ?></span>
</div>

<div class="adm-card adm-card--flush">
    <?php if (!$rows): ?>
        <p class="adm-empty">Заявок нет.</p>
    <?php else: ?>
        <table class="adm-table">
            <thead><tr><th scope="col">№</th><th scope="col">Дата</th><th scope="col">Тип</th><th scope="col">Контакт</th><th scope="col">Суть</th><th scope="col">Статус</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <?php $d = json_decode($r['payload'], true) ?: []; $u = '/admin/requests/' . (int) $r['id'] . '/'; ?>
                <tr data-href="<?= e($u) ?>"<?= $r['status'] === 'new' ? ' class="is-new"' : '' ?>>
                    <td class="adm-table__maincell"><a class="adm-table__main" href="<?= e($u) ?>"><b>№ <?= (int) $r['id'] ?></b></a></td>
                    <td data-label="Дата"><?= e(date('d.m.Y H:i', strtotime($r['created_at']))) ?></td>
                    <td data-label="Тип"><?= e($types[$r['type']] ?? $r['type']) ?></td>
                    <td data-label="Контакт"><b><?= e($d['name'] ?? '') ?></b><small><?= e($d['phone'] ?? $d['contact'] ?? ($r['type'] === 'subscribe' ? '' : ($d['email'] ?? ''))) ?></small></td>
                    <td data-label="Суть"><?= e($summary($r['type'], $d)) ?></td>
                    <td data-label="Статус"><?= $r['status'] === 'new' ? '<span class="pill pill--new">Новая</span>' : '<span class="pill pill--ok">Обработана</span>' ?></td>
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
                <?php else: ?><a href="<?= e($link(['type' => $type, 'status' => $status, 'page' => $i > 1 ? $i : null])) ?>"><?= $i ?></a><?php endif; ?>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
</div>
