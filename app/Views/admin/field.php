<?php
/**
 * Одно поле формы CRUD по описанию из App\Admin\Resources. @var array $f @var array $row
 */
use App\Admin\Controller;
use App\Admin\Uploads;

$type = $f['type'];
$name = $f['name'] ?? '';
$val = $row[$name] ?? '';
$id = 'f-' . $name;
$col = $f['col'] ?? 'full';
$req = !empty($f['required']);
$help = $f['help'] ?? '';
$label = static fn () => '<span class="adm-label">' . e($f['label']) . ($req ? ' <i class="adm-req" aria-hidden="true">*</i>' : '') . '</span>';
$helpHtml = $help !== '' ? '<span class="adm-help" id="' . $id . '-help">' . e($help) . '</span>' : '';
$describe = $help !== '' ? ' aria-describedby="' . $id . '-help"' : '';
$asArray = static fn ($v) => is_array($v) ? $v : (json_decode((string) $v, true) ?: []);
$icons = ['butterfly', 'star', 'sparkles', 'heart', 'gift', 'percent', 'shopping-bag', 'shirt', 'utensils', 'gamepad-2', 'clapperboard', 'film', 'ticket',
    'baby', 'toy-brick', 'ferris-wheel', 'tent', 'party-popper', 'trees', 'square-parking', 'car', 'wifi', 'banknote', 'luggage', 'users', 'shield-check',
    'store', 'building-2', 'layers', 'map-pinned', 'map-pin', 'clock', 'calendar', 'phone', 'mail', 'info', 'receipt', 'house', 'navigation'];

switch ($type):
    case 'seo': ?>
        <label class="adm-field adm-col-full">
            <span class="adm-label">Title</span>
            <input class="adm-input" type="text" name="seo_title" value="<?= e($row['seo_title'] ?? '') ?>" maxlength="255" data-count="70">
        </label>
        <label class="adm-field adm-col-full">
            <span class="adm-label">Description</span>
            <textarea class="adm-input" name="seo_description" rows="2" maxlength="500" data-count="160"><?= e($row['seo_description'] ?? '') ?></textarea>
        </label>
        <label class="adm-field adm-col-full">
            <span class="adm-label">H1</span>
            <input class="adm-input" type="text" name="seo_h1" value="<?= e($row['seo_h1'] ?? '') ?>" maxlength="255">
        </label>
        <?php break;

    case 'checkbox': ?>
        <label class="adm-field adm-col-<?= $col ?> adm-check">
            <input type="checkbox" name="<?= e($name) ?>" value="1"<?= (int) $val === 1 ? ' checked' : '' ?>>
            <span><?= e($f['label']) ?></span>
        </label>
        <?php break;

    case 'textarea': ?>
        <label class="adm-field adm-col-<?= $col ?>">
            <?= $label() ?>
            <textarea class="adm-input" id="<?= $id ?>" name="<?= e($name) ?>" rows="<?= (int) ($f['rows'] ?? 4) ?>"<?= isset($f['max']) ? ' maxlength="' . (int) $f['max'] . '"' : '' ?><?= $req ? ' required' : '' ?><?= $describe ?>><?= e($val) ?></textarea>
            <?= $helpHtml ?>
        </label>
        <?php break;

    case 'html': ?>
        <div class="adm-field adm-col-full">
            <span class="adm-label" id="<?= $id ?>-label"><?= e($f['label']) ?></span>
            <div class="adm-editor" data-editor>
                <div class="adm-editor__bar" role="toolbar" aria-label="Оформление текста">
                    <button type="button" data-cmd="formatBlock" data-arg="p" title="Абзац">¶</button>
                    <button type="button" data-cmd="formatBlock" data-arg="h2" title="Заголовок">H2</button>
                    <button type="button" data-cmd="formatBlock" data-arg="h3" title="Подзаголовок">H3</button>
                    <button type="button" data-cmd="bold" title="Жирный"><b>Ж</b></button>
                    <button type="button" data-cmd="italic" title="Курсив"><i>К</i></button>
                    <button type="button" data-cmd="insertUnorderedList" title="Список">• —</button>
                    <button type="button" data-cmd="insertOrderedList" title="Нумерованный список">1.</button>
                    <button type="button" data-cmd="createLink" title="Ссылка"><?= icon('link') ?></button>
                    <button type="button" data-cmd="unlink" title="Убрать ссылку">⊘</button>
                    <button type="button" data-cmd="removeFormat" title="Очистить оформление">Tx</button>
                    <button type="button" data-cmd="source" title="HTML-код" class="adm-editor__src">&lt;/&gt;</button>
                </div>
                <div class="adm-editor__area prose" contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="<?= $id ?>-label"></div>
                <textarea class="adm-input adm-editor__code" name="<?= e($name) ?>" rows="10" hidden><?= e($val) ?></textarea>
            </div>
            <?= $helpHtml ?>
        </div>
        <?php break;

    case 'select': ?>
        <label class="adm-field adm-col-<?= $col ?>">
            <?= $label() ?>
            <select class="adm-input adm-select" id="<?= $id ?>" name="<?= e($name) ?>"<?= $req ? ' required' : '' ?><?= $describe ?>>
                <?php if (isset($f['empty']) || !$req): ?><option value=""><?= e($f['empty'] ?? '—') ?></option><?php endif; ?>
                <?php foreach (($f['options'])() as $k => $l): ?>
                    <option value="<?= e($k) ?>"<?= (string) $val === (string) $k ? ' selected' : '' ?>><?= e($l) ?></option>
                <?php endforeach; ?>
            </select>
            <?= $helpHtml ?>
        </label>
        <?php break;

    case 'multiselect':
        $selected = array_map('strval', (array) $val); ?>
        <fieldset class="adm-field adm-col-<?= $col ?>"<?= isset($f['filter_by']) ? ' data-filter-by="' . e($f['filter_by']) . '"' : '' ?>>
            <legend class="adm-label"><?= e($f['label']) ?></legend>
            <div class="adm-checks">
                <?php foreach (($f['grouped'])() as $groupId => $group): ?>
                    <div class="adm-checks__group" data-group="<?= e($groupId) ?>">
                        <?php foreach ($group['items'] as $k => $l): ?>
                            <label class="adm-check adm-check--sm"><input type="checkbox" name="<?= e($name) ?>[]" value="<?= e($k) ?>"<?= in_array((string) $k, $selected, true) ? ' checked' : '' ?>><span><?= e($l) ?></span></label>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <?= $helpHtml ?>
        </fieldset>
        <?php break;

    case 'icon': ?>
        <label class="adm-field adm-col-<?= $col ?>">
            <?= $label() ?>
            <span class="adm-icon-pick">
                <span class="adm-icon-pick__preview" data-icon-preview><?= icon($val ?: 'star') ?></span>
                <select class="adm-input adm-select" id="<?= $id ?>" name="<?= e($name) ?>" data-icon-select>
                    <option value="">—</option>
                    <?php foreach ($icons as $ic): ?><option value="<?= e($ic) ?>"<?= $val === $ic ? ' selected' : '' ?>><?= e($ic) ?></option><?php endforeach; ?>
                </select>
            </span>
        </label>
        <?php break;

    case 'image':
        $preview = Uploads::preview((string) $val); ?>
        <div class="adm-field adm-col-<?= $col ?>">
            <?= $label() ?>
            <div class="adm-upload">
                <div class="adm-upload__preview<?= !empty($f['single']) ? ' adm-upload__preview--contain' : '' ?>" data-upload-preview>
                    <?php if ($val !== ''): ?><img src="<?= e($preview) ?>" alt=""><?php else: ?><?= icon('image') ?><?php endif; ?>
                </div>
                <div class="adm-upload__ctrl">
                    <input class="adm-file" type="file" id="<?= $id ?>" name="<?= e($name) ?>" accept="image/jpeg,image/png,image/webp,image/gif" data-upload<?= $describe ?>>
                    <?php if ($val !== ''): ?>
                        <label class="adm-check adm-check--sm"><input type="checkbox" name="_del_<?= e($name) ?>" value="1"><span>Убрать картинку</span></label>
                    <?php endif; ?>
                    <?= $helpHtml ?>
                </div>
            </div>
        </div>
        <?php break;

    case 'file': ?>
        <div class="adm-field adm-col-<?= $col ?>">
            <?= $label() ?>
            <?php if ($val !== ''): ?>
                <p class="adm-current"><a href="<?= e($val) ?>" target="_blank" rel="noopener"><?= e(basename((string) $val)) ?></a>
                    <label class="adm-check adm-check--sm"><input type="checkbox" name="_del_<?= e($name) ?>" value="1"><span>Убрать</span></label></p>
            <?php endif; ?>
            <div class="adm-file-row">
                <input class="adm-file" type="file" name="<?= e($name) ?>" accept="<?= e(implode(',', array_map(static fn ($x) => '.' . $x, $f['allowed']))) ?>">
                <span class="muted">или ссылка</span>
                <input class="adm-input" type="text" name="<?= e($name) ?>_url" value="" placeholder="https://… или /promotions/…" aria-label="Ссылка вместо файла">
            </div>
            <?= $helpHtml ?>
        </div>
        <?php break;

    case 'gallery': ?>
        <div class="adm-field adm-col-full">
            <?= $label() ?>
            <?php if ($val): ?>
                <ul class="adm-gallery">
                    <?php foreach ($val as $img): ?>
                        <li class="adm-gallery__item">
                            <img src="<?= e(Uploads::preview($img['image'])) ?>" alt="" loading="lazy">
                            <label class="adm-gallery__sort"><span>№</span><input class="adm-input" type="number" name="<?= e($name) ?>_sort[<?= (int) $img['id'] ?>]" value="<?= (int) $img['sort'] ?>" aria-label="Порядок"></label>
                            <label class="adm-check adm-check--sm"><input type="checkbox" name="<?= e($name) ?>_del[]" value="<?= (int) $img['id'] ?>"><span>Удалить</span></label>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <input class="adm-file" type="file" name="<?= e($name) ?>_new[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple>
            <span class="adm-help">Можно выбрать сразу несколько фото. Порядок — по номеру.</span>
        </div>
        <?php break;

    case 'hours':
        $h = $asArray($val); ?>
        <div class="adm-field adm-col-full">
            <?= $label() ?>
            <div class="adm-hours">
                <?php foreach (Controller::DAYS as $k => $d): ?>
                    <label><span><?= $d ?></span><input class="adm-input" type="text" name="<?= e($name) ?>[<?= $k ?>]" value="<?= e($h[$k] ?? '') ?>" placeholder="10:00–21:00"></label>
                <?php endforeach; ?>
                <button class="adm-btn adm-btn--sm" type="button" data-hours-copy>Как в понедельник</button>
            </div>
            <?= $helpHtml ?>
        </div>
        <?php break;

    case 'socials':
        $s = $asArray($val); ?>
        <div class="adm-field adm-col-full">
            <?= $label() ?>
            <div class="adm-socials">
                <?php foreach (Controller::SOCIALS as $k => $l): ?>
                    <label><span><?= e($l) ?></span><input class="adm-input" type="text" inputmode="url" name="<?= e($name) ?>[<?= $k ?>]" value="<?= e($s[$k] ?? '') ?>" placeholder="https://"></label>
                <?php endforeach; ?>
            </div>
        </div>
        <?php break;

    case 'password': ?>
        <label class="adm-field adm-col-<?= $col ?>">
            <?= $label() ?>
            <input class="adm-input" type="password" id="<?= $id ?>" name="<?= e($name) ?>" value="" autocomplete="new-password" minlength="10"<?= $describe ?>>
            <?= $helpHtml ?>
        </label>
        <?php break;

    default:
        $inputType = match ($type) {
            'number' => 'number', 'date' => 'date', 'datetime' => 'datetime-local', 'email' => 'email', default => 'text',
        };
        if ($type === 'datetime' && $val) {
            $val = date('Y-m-d\TH:i', strtotime((string) $val));
        } ?>
        <label class="adm-field adm-col-<?= $col ?>">
            <?= $label() ?>
            <input class="adm-input" type="<?= $inputType ?>" id="<?= $id ?>" name="<?= e($name) ?>" value="<?= e($val) ?>"<?= $req ? ' required' : '' ?><?= $describe ?>
                <?= $type === 'slug' ? ' pattern="[a-z0-9\-]*" data-slug-from="' . e($f['source']) . '" placeholder="создастся из названия"' : '' ?>
                <?= in_array($type, ['text', 'slug', 'url', 'email'], true) ? ' maxlength="' . (int) ($f['max'] ?? 255) . '"' : '' ?>>
            <?= $helpHtml ?>
        </label>
<?php endswitch;
