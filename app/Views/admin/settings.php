<?php
/**
 * Форма «ключ → значение» (настройки, первый экран, «Арендаторам»).
 * @var array $groups @var array $values @var array $errors @var string $route @var string|null $publicUrl
 */
use App\Admin\Uploads;

$icons = ['butterfly', 'star', 'sparkles', 'car', 'users', 'shield-check', 'map-pinned', 'gamepad-2', 'store', 'building-2', 'layers', 'percent',
    'heart', 'gift', 'square-parking', 'clock', 'calendar', 'ticket', 'clapperboard', 'utensils', 'shopping-bag', 'baby', 'trees', 'wifi',
    'coins', 'key-round', 'megaphone', 'monitor', 'tv', 'file-text', 'party-popper', 'message-circle'];
$tenantOptions = $route === 'tenant-page' ? App\Core\DB::all('SELECT slug, title FROM tenants WHERE active = 1 ORDER BY title') : [];

/** Строка повторяющегося блока (для <template> — с индексом __i__). */
$rowHtml = static function (string $key, array $columns, $i, array $item) use ($icons): string {
    $h = '<div class="adm-rows__row">';
    foreach ($columns as $c => [$label, $type]) {
        $n = e($key) . '[' . $i . '][' . e($c) . ']';
        if ($type === 'icon') {
            $h .= '<label class="adm-rows__cell adm-rows__cell--icon"><span class="visually-hidden">' . e($label) . '</span><span class="adm-icon-pick"><span class="adm-icon-pick__preview" data-icon-preview>'
                . icon(($item[$c] ?? '') ?: 'star') . '</span><select class="adm-input adm-select" name="' . $n . '" data-icon-select><option value="">—</option>';
            foreach ($icons as $ic) {
                $h .= '<option value="' . e($ic) . '"' . (($item[$c] ?? '') === $ic ? ' selected' : '') . '>' . e($ic) . '</option>';
            }
            $h .= '</select></span></label>';
        } elseif ($type === 'date') {
            $h .= '<label class="adm-rows__cell"><span class="visually-hidden">' . e($label) . '</span><input class="adm-input" type="date" name="' . $n . '" value="' . e($item[$c] ?? '') . '"></label>';
        } else {
            $h .= '<label class="adm-rows__cell"><span class="visually-hidden">' . e($label) . '</span><input class="adm-input" type="text" name="' . $n . '" value="' . e($item[$c] ?? '') . '" placeholder="' . e($label) . '"></label>';
        }
    }
    return $h . '<button class="adm-icon-btn" type="button" data-row-remove title="Удалить строку">' . icon('x', '', 'Удалить строку') . '</button></div>';
};
?>
<?php if (!empty($publicUrl)): ?>
    <div class="adm-toolbar"><span></span><a class="adm-btn" href="<?= e($publicUrl) ?>" target="_blank" rel="noopener"><?= icon('external-link') ?>Открыть на сайте</a></div>
<?php endif; ?>

<?php if ($errors): ?>
    <div class="adm-alert adm-alert--error" role="alert"><?= icon('info') ?><div><?= nl2br(e(implode("\n", $errors))) ?></div></div>
<?php endif; ?>

<form class="adm-form" method="post" enctype="multipart/form-data" action="/admin/<?= e($route) ?>/" data-dirty-guard>
    <?= csrf_field() ?>
    <?php foreach ($groups as $title => $fields): ?>
        <fieldset class="adm-card adm-fieldset">
            <legend class="adm-h2"><?= e($title) ?></legend>
            <div class="adm-fields">
            <?php foreach ($fields as $f):
                [$key, $label, $type] = $f;
                $val = $values[$key] ?? '';
                $col = $f['col'] ?? 'full';
                $help = isset($f['help']) ? '<span class="adm-help">' . e($f['help']) . '</span>' : '';
                switch ($type):
                    case 'html': ?>
                        <div class="adm-field adm-col-full">
                            <span class="adm-label" id="s-<?= e($key) ?>"><?= e($label) ?></span>
                            <div class="adm-editor" data-editor>
                                <div class="adm-editor__bar" role="toolbar" aria-label="Оформление текста">
                                    <button type="button" data-cmd="bold" title="Жирный"><b>Ж</b></button>
                                    <button type="button" data-cmd="italic" title="Курсив"><i>К</i></button>
                                    <button type="button" data-cmd="insertUnorderedList" title="Список">• —</button>
                                    <button type="button" data-cmd="createLink" title="Ссылка"><?= icon('link') ?></button>
                                    <button type="button" data-cmd="unlink" title="Убрать ссылку">⊘</button>
                                    <button type="button" data-cmd="removeFormat" title="Очистить оформление">Tx</button>
                                    <button type="button" data-cmd="source" title="HTML-код" class="adm-editor__src">&lt;/&gt;</button>
                                </div>
                                <div class="adm-editor__area prose" contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="s-<?= e($key) ?>"></div>
                                <textarea class="adm-input adm-editor__code" name="<?= e($key) ?>" rows="6" hidden><?= e($val) ?></textarea>
                            </div>
                            <?= $help ?>
                        </div>
                        <?php break;
                    case 'image': ?>
                        <div class="adm-field adm-col-<?= $col ?>">
                            <span class="adm-label"><?= e($label) ?></span>
                            <div class="adm-upload">
                                <div class="adm-upload__preview<?= !empty($f['single']) ? ' adm-upload__preview--contain' : '' ?>" data-upload-preview>
                                    <?php if ($val !== ''): ?><img src="<?= e(Uploads::preview((string) $val)) ?>" alt=""><?php else: ?><?= icon('image') ?><?php endif; ?>
                                </div>
                                <div class="adm-upload__ctrl">
                                    <input class="adm-file" type="file" name="<?= e($key) ?>" accept="image/jpeg,image/png,image/webp,image/gif" data-upload aria-label="<?= e($label) ?>">
                                    <?php if ($val !== ''): ?><label class="adm-check adm-check--sm"><input type="checkbox" name="_del_<?= e($key) ?>" value="1"><span>Убрать</span></label><?php endif; ?>
                                    <?= $help ?>
                                </div>
                            </div>
                        </div>
                        <?php break;
                    case 'video': ?>
                        <div class="adm-field adm-col-<?= $col ?>">
                            <span class="adm-label"><?= e($label) ?></span>
                            <?php if ($val !== ''): ?>
                                <video class="adm-video" src="<?= e($val) ?>" muted loop playsinline preload="metadata" controls></video>
                                <label class="adm-check adm-check--sm"><input type="checkbox" name="_del_<?= e($key) ?>" value="1"><span>Убрать видео</span></label>
                            <?php endif; ?>
                            <input class="adm-file" type="file" name="<?= e($key) ?>" accept="<?= e(implode(',', array_map(static fn ($x) => 'video/' . $x, $f['ext']))) ?>" aria-label="<?= e($label) ?>">
                            <?= $help ?>
                        </div>
                        <?php break;
                    case 'file': ?>
                        <div class="adm-field adm-col-<?= $col ?>">
                            <span class="adm-label"><?= e($label) ?></span>
                            <?php if ($val !== '' && is_file(PUB . $val)): ?>
                                <a class="adm-link" href="<?= e($val) ?>" target="_blank" rel="noopener"><?= icon('file-text') ?><?= e(basename($val)) ?> · <?= e(mediakit($val)['size'] ?? '') ?></a>
                                <label class="adm-check adm-check--sm"><input type="checkbox" name="_del_<?= e($key) ?>" value="1"><span>Убрать файл</span></label>
                            <?php endif; ?>
                            <input class="adm-file" type="file" name="<?= e($key) ?>" accept="<?= e(implode(',', array_map(static fn ($x) => $x === 'pdf' ? 'application/pdf' : '.' . $x, $f['ext']))) ?>" aria-label="<?= e($label) ?>">
                            <?= $help ?>
                        </div>
                        <?php break;
                    case 'rows':
                    case 'hours_special':
                        $columns = $type === 'rows' ? $f['columns'] : ['date' => ['Дата', 'date'], 'text' => ['Режим', 'text']];
                        if ($type === 'hours_special') {
                            $items = [];
                            foreach ((json_decode((string) $val, true) ?: []) as $d => $t) {
                                $items[] = ['date' => $d, 'text' => $t];
                            }
                        } else {
                            $items = is_array($val) ? $val : [];
                        } ?>
                        <div class="adm-field adm-col-full">
                            <?php if ($label !== ''): ?><span class="adm-label"><?= e($label) ?></span><?php endif; ?>
                            <div class="adm-rows" data-rows>
                                <div class="adm-rows__list" data-rows-list>
                                    <?php foreach ($items as $i => $item): ?><?= $rowHtml($key, $columns, $i, $item) ?><?php endforeach; ?>
                                </div>
                                <template data-rows-template><?= $rowHtml($key, $columns, '__i__', []) ?></template>
                                <button class="adm-btn adm-btn--sm" type="button" data-row-add>+ Добавить строку</button>
                            </div>
                            <?= $help ?>
                        </div>
                        <?php break;
                    case 'tenants':
                        $sel = is_array($val) ? $val : []; ?>
                        <label class="adm-field adm-col-full">
                            <span class="adm-label"><?= e($label) ?></span>
                            <select class="adm-input adm-multi" name="<?= e($key) ?>[]" multiple size="10">
                                <?php foreach ($tenantOptions as $t): ?>
                                    <option value="<?= e($t['slug']) ?>"<?= in_array($t['slug'], $sel, true) ? ' selected' : '' ?>><?= e($t['title']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?= $help ?>
                        </label>
                        <?php break;
                    case 'lines': ?>
                        <label class="adm-field adm-col-full">
                            <span class="adm-label"><?= e($label) ?></span>
                            <textarea class="adm-input" name="<?= e($key) ?>" rows="6"><?= e(implode("\n", is_array($val) ? $val : [])) ?></textarea>
                            <?= $help ?>
                        </label>
                        <?php break;
                    case 'images':
                        $list = is_array($val) ? $val : []; ?>
                        <div class="adm-field adm-col-full">
                            <?php if ($list): ?>
                                <ul class="adm-gallery">
                                    <?php foreach ($list as $img): ?>
                                        <li class="adm-gallery__item">
                                            <img src="<?= e(Uploads::preview($img)) ?>" alt="" loading="lazy">
                                            <label class="adm-check adm-check--sm"><input type="checkbox" name="<?= e($key) ?>_del[]" value="<?= e($img) ?>"><span>Удалить</span></label>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                            <input class="adm-file" type="file" name="<?= e($key) ?>_new[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple aria-label="Добавить фото">
                            <span class="adm-help">Можно выбрать сразу несколько фото.</span>
                        </div>
                        <?php break;
                    default: ?>
                        <label class="adm-field adm-col-<?= $col ?>">
                            <span class="adm-label"><?= e($label) ?></span>
                            <?php if ($type === 'textarea'): ?>
                                <textarea class="adm-input" name="<?= e($key) ?>" rows="3"><?= e($val) ?></textarea>
                            <?php else: ?>
                                <input class="adm-input" type="<?= $type === 'email' ? 'email' : 'text' ?>"<?= $type === 'url' ? ' inputmode="url"' : '' ?> name="<?= e($key) ?>" value="<?= e($val) ?>">
                            <?php endif; ?>
                            <?= $help ?>
                        </label>
                <?php endswitch; ?>
            <?php endforeach; ?>
            </div>
        </fieldset>
    <?php endforeach; ?>
    <div class="adm-savebar">
        <button class="adm-btn adm-btn--primary" type="submit"><?= icon('check') ?>Сохранить</button>
    </div>
</form>
