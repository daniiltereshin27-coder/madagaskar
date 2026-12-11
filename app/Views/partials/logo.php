<?php
/**
 * Логотип ТРЦ: фирменная бабочка + «мадагаскар» + «центр внимания города» (на телефоне слоган скрыт).
 * Векторы — в спрайте иконок (symbol butterfly, brand-word, brand-tagline), исходник —
 * public/assets/brand/logo.svg. Загруженный в админке файл («Настройки» → «Логотип») заменяет его.
 *
 * @var string|null $variant  'light' — белая надпись для тёмного футера
 * @var bool|null   $link     оборачивать в ссылку на главную (по умолчанию да)
 */
$variant = $variant ?? '';
$link = $link ?? true;
$custom = setting('logo_path');
$tag = $link ? 'a' : 'span';
$attrs = $link ? ' href="/" aria-label="ТРЦ «Мадагаскар» — на главную"' : ' role="img" aria-label="ТРЦ «Мадагаскар»"';
$sprite = e(asset('icons/sprite.svg'));
?>
<<?= $tag ?> class="logo<?= $variant === 'light' ? ' logo--light' : '' ?>"<?= $attrs ?>>
<?php if ($custom !== ''): ?>
    <img src="<?= e($custom) ?>" alt="ТРЦ «Мадагаскар»" width="200" height="40">
<?php else: ?>
    <svg class="logo__img" viewBox="0 0 1640 284" aria-hidden="true">
        <use class="logo__mark" href="<?= $sprite ?>#butterfly" width="454" height="284"></use>
        <use href="<?= $sprite ?>#brand-word"></use>
        <use class="logo__tagline" href="<?= $sprite ?>#brand-tagline"></use>
    </svg>
<?php endif; ?>
</<?= $tag ?>>
