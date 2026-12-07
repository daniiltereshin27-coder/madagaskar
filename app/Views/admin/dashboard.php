<?php
/** Сводка. @var array $stats @var array $requests @var array $expiring */
$types = App\Admin\Controller::REQUEST_TYPES;
?>
<div class="adm-stats">
    <?php foreach ($stats as [$label, $n, $href, $ic]): ?>
        <a class="adm-card adm-stat" href="<?= e($href) ?>">
            <span class="adm-stat__icon"><?= icon($ic) ?></span>
            <span class="adm-stat__n"><?= $n ?></span>
            <span class="adm-stat__label"><?= e($label) ?></span>
        </a>
    <?php endforeach; ?>
</div>

<div class="adm-quick">
    <a class="adm-btn" href="/admin/promotions/new/"><?= icon('percent') ?>Добавить акцию</a>
    <a class="adm-btn" href="/admin/events/new/"><?= icon('calendar') ?>Добавить мероприятие</a>
    <a class="adm-btn" href="/admin/tenants/new/"><?= icon('store') ?>Добавить арендатора</a>
    <a class="adm-btn" href="/admin/banners/new/"><?= icon('image') ?>Добавить баннер</a>
</div>

<div class="adm-grid2">
    <section class="adm-card">
        <h2 class="adm-h2">Новые заявки</h2>
        <?php if (!$requests): ?>
            <p class="muted">Новых заявок нет.</p>
        <?php else: ?>
            <ul class="adm-mini">
                <?php foreach ($requests as $r): ?>
                    <?php $d = json_decode($r['payload'], true) ?: []; ?>
                    <li><a href="/admin/requests/<?= (int) $r['id'] ?>/">
                        <b><?= e($types[$r['type']] ?? $r['type']) ?></b>
                        <span><?= e($d['name'] ?? $d['email'] ?? $d['phone'] ?? '') ?></span>
                        <small><?= e(date('d.m H:i', strtotime($r['created_at']))) ?></small>
                    </a></li>
                <?php endforeach; ?>
            </ul>
            <a class="adm-link" href="/admin/requests/?status=new">Все новые заявки →</a>
        <?php endif; ?>
    </section>
    <section class="adm-card">
        <h2 class="adm-h2">Акции, которые заканчиваются в ближайшую неделю</h2>
        <?php if (!$expiring): ?>
            <p class="muted">Таких нет.</p>
        <?php else: ?>
            <ul class="adm-mini">
                <?php foreach ($expiring as $p): ?>
                    <li><a href="/admin/promotions/<?= (int) $p['id'] ?>/"><b><?= e($p['title']) ?></b><small>до <?= e(ru_date($p['date_to'])) ?></small></a></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <p class="adm-help">После даты окончания акция сама уходит в архив. Чтобы продлить — поменяйте дату.</p>
    </section>
</div>
