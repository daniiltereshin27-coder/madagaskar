<?php
/** Форма записи. @var array $res @var array $row @var array|null $old @var array $errors */
$base = '/admin/' . $res['name'] . '/';
$publicUrl = $old && isset($res['url']) ? ($res['url'])($old) : null;
$canDelete = $old && ($res['delete'] ?? true) !== false && (!isset($res['can_delete']) || ($res['can_delete'])($old));
$groups = [];
$current = '';
foreach ($res['fields'] as $f) {
    if (isset($f['group'])) {
        $current = $f['group'];
        continue;
    }
    if (isset($f['when']) && !($f['when'])($old ?? $row)) {
        continue;
    }
    if (($f['type'] ?? '') === 'seo') {
        $groups['SEO'][] = $f;
        continue;
    }
    $groups[$current][] = $f;
}
?>
<div class="adm-toolbar">
    <a class="adm-link" href="<?= e($base) ?>">← <?= e($res['title']) ?></a>
    <?php if ($publicUrl): ?><a class="adm-btn" href="<?= e($publicUrl) ?>" target="_blank" rel="noopener"><?= icon('external-link') ?>Открыть на сайте</a><?php endif; ?>
</div>

<?php if ($errors): ?>
    <div class="adm-alert adm-alert--error" role="alert"><?= icon('info') ?><div><?= nl2br(e(implode("\n", $errors))) ?></div></div>
<?php endif; ?>

<form class="adm-form" method="post" enctype="multipart/form-data" action="<?= e($old ? $base . (int) $old['id'] . '/' : $base . 'new/') ?>" data-dirty-guard>
    <?= csrf_field() ?>
    <?php foreach ($groups as $title => $fields): ?>
        <fieldset class="adm-card adm-fieldset">
            <?php if ($title !== ''): ?><legend class="adm-h2"><?= e($title) ?></legend><?php endif; ?>
            <?php if ($title === 'SEO'): ?>
                <p class="adm-help">К title автоматически добавляется «— <?= e(setting('site_name_short') . ' ' . setting('city')) ?>». Пустые поля заполняются по шаблону: title и H1 — из названия, description — из текста.</p>
            <?php endif; ?>
            <div class="adm-fields">
                <?php foreach ($fields as $f): ?>
                    <?= partial('admin/field', ['f' => $f, 'row' => $row]) ?>
                <?php endforeach; ?>
            </div>
        </fieldset>
    <?php endforeach; ?>

    <div class="adm-savebar">
        <button class="adm-btn adm-btn--primary" type="submit"><?= icon('check') ?>Сохранить</button>
        <button class="adm-btn" type="submit" name="_close" value="1">Сохранить и закрыть</button>
        <?php if ($canDelete): ?>
            <button class="adm-btn adm-btn--danger" type="submit" form="delete-form" data-confirm="Удалить «<?= e($old['title'] ?? $old['email'] ?? $old['old_url'] ?? '') ?>»? Это нельзя отменить.">Удалить</button>
        <?php endif; ?>
    </div>
</form>
<?php if ($canDelete): ?>
    <form id="delete-form" method="post" action="<?= e($base . (int) $old['id'] . '/delete/') ?>" hidden><?= csrf_field() ?></form>
<?php endif; ?>
