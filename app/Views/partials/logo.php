<?php
/**
 * Логотип. Чтобы заменить условный логотип на финальный — загрузите файл в админке
 * («Настройки» → «Логотип») или замените разметку ниже одним SVG.
 *
 * @var string|null $variant  'light' — для тёмного футера
 * @var bool|null   $link     оборачивать в ссылку на главную (по умолчанию да)
 */
$variant = $variant ?? '';
$link = $link ?? true;
$custom = setting('logo_path');
$tag = $link ? 'a' : 'span';
$attrs = $link ? ' href="/" aria-label="ТРЦ «Мадагаскар» — на главную"' : '';
?>
<<?= $tag ?> class="logo<?= $variant === 'light' ? ' logo--light' : '' ?>"<?= $attrs ?>>
<?php if ($custom !== ''): ?>
    <img src="<?= e($custom) ?>" alt="ТРЦ «Мадагаскар»" width="200" height="40">
<?php else: ?>
    <svg class="logo__mark" viewBox="0 0 48 40" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path class="wing wing--l" d="M23 13.5C20.6 7.6 14.6 3.2 8.6 3.4 3 3.6 2.6 10.6 6.4 15.2c2.4 2.9 6.2 4.3 10 4-3.8 1.4-6.8 4.8-6 9 .8 4.2 6 4.8 9.1.9 1.6-2 2.8-4.6 3.5-7.4"/>
        <path class="wing wing--r" d="M25 13.5c2.4-5.9 8.4-10.3 14.4-10.1 5.6.2 6 7.2 2.2 11.8-2.4 2.9-6.2 4.3-10 4 3.8 1.4 6.8 4.8 6 9-.8 4.2-6 4.8-9.1.9-1.6-2-2.8-4.6-3.5-7.4"/>
    </svg>
    <span class="logo__text">Мадагаскар</span>
<?php endif; ?>
</<?= $tag ?>>
