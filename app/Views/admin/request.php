<?php
/** Карточка заявки. @var array $row @var array $payload */
$types = App\Admin\Controller::REQUEST_TYPES;
$labels = [
    'name' => 'Имя', 'phone' => 'Телефон', 'email' => 'E-mail', 'contact' => 'Телефон или e-mail', 'message' => 'Вопрос',
    'company' => 'Компания', 'profile' => 'Профиль', 'area' => 'Площадь, м²', 'comment' => 'Комментарий', 'date' => 'Дата показа',
    'receipt' => 'Номер чека', 'event_id' => 'Мероприятие', 'format' => 'Формат рекламы',
];
if (!empty($payload['event_id'])) {
    $ev = App\Core\DB::one('SELECT title, slug FROM events WHERE id = ?', [(int) $payload['event_id']]);
}
?>
<div class="adm-toolbar"><a class="adm-link" href="/admin/requests/">← Заявки</a></div>

<div class="adm-grid2 adm-grid2--wide">
    <section class="adm-card">
        <dl class="adm-dl">
            <div><dt>Тип</dt><dd><?= e($types[$row['type']] ?? $row['type']) ?></dd></div>
            <div><dt>Получена</dt><dd><?= e(date('d.m.Y H:i', strtotime($row['created_at']))) ?></dd></div>
            <?php foreach ($payload as $k => $v): ?>
                <?php if ($k === 'event_id'): ?>
                    <div><dt>Мероприятие</dt><dd><?php if (!empty($ev)): ?><a href="/events/<?= e($ev['slug']) ?>/" target="_blank" rel="noopener"><?= e($ev['title']) ?></a><?php else: ?>№<?= (int) $v ?><?php endif; ?></dd></div>
                    <?php continue; ?>
                <?php endif; ?>
                <div><dt><?= e($labels[$k] ?? $k) ?></dt><dd>
                    <?php $v = is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE); ?>
                    <?php if ($k === 'phone' || ($k === 'contact' && !str_contains($v, '@'))): ?><a href="<?= e(phone_href($v)) ?>"><?= e($v) ?></a>
                    <?php elseif ($k === 'email' || ($k === 'contact' && str_contains($v, '@'))): ?><a href="mailto:<?= e($v) ?>"><?= e($v) ?></a>
                    <?php else: ?><?= nl2br(e($v)) ?><?php endif; ?>
                </dd></div>
            <?php endforeach; ?>
            <?php if ($row['file'] !== ''): ?>
                <div><dt>Файл</dt><dd><a href="/admin/requests/<?= (int) $row['id'] ?>/file/" target="_blank" rel="noopener">Открыть вложение</a></dd></div>
            <?php endif; ?>
            <?php if ($row['page'] !== ''): ?><div><dt>Страница</dt><dd><a href="<?= e($row['page']) ?>" target="_blank" rel="noopener"><?= e($row['page']) ?></a></dd></div><?php endif; ?>
            <div><dt>IP</dt><dd class="muted"><?= e($row['ip']) ?></dd></div>
        </dl>
    </section>
    <section class="adm-card">
        <h2 class="adm-h2">Статус</h2>
        <p><?= $row['status'] === 'new' ? '<span class="pill pill--new">Новая</span>' : '<span class="pill pill--ok">Обработана</span>' ?></p>
        <form method="post" action="/admin/requests/<?= (int) $row['id'] ?>/">
            <?= csrf_field() ?>
            <?php if ($row['status'] === 'new'): ?>
                <input type="hidden" name="status" value="done">
                <button class="adm-btn adm-btn--primary" type="submit" name="_back" value="1"><?= icon('check') ?>Обработана</button>
            <?php else: ?>
                <input type="hidden" name="status" value="new">
                <button class="adm-btn" type="submit">Вернуть в новые</button>
            <?php endif; ?>
        </form>
    </section>
</div>
