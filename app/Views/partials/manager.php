<?php
/**
 * Карточка менеджера (страницы «Арендаторам» и «Реклама»): без фото — подпись, короткий текст,
 * телефон и e-mail крупными плитками, бабочка-водяной знак в углу.
 * @var string $title @var string $text @var string $phone @var string $email @var string $goal  rent|advertising
 */
?>
<aside class="block manager" aria-label="<?= e($title) ?>">
    <?= icon('butterfly', 'manager__mark') ?>
    <p class="manager__eyebrow"><?= icon('headset') ?>На связи</p>
    <h2 class="h3 manager__title"><?= e($title) ?></h2>
    <?php if ($text !== ''): ?><p class="manager__text"><?= typo($text) ?></p><?php endif; ?>
    <div class="manager__contacts">
        <?php if ($phone !== ''): ?>
            <a class="manager__line" href="<?= e(phone_href($phone)) ?>" data-goal="click_phone" data-goal-param="<?= e($goal) ?>">
                <span class="icon-circle tone-peach"><?= icon('phone') ?></span>
                <span><small>Телефон</small><?= e($phone) ?></span>
            </a>
        <?php endif; ?>
        <?php if ($email !== ''): ?>
            <a class="manager__line" href="mailto:<?= e($email) ?>" data-goal="click_email" data-goal-param="<?= e($goal) ?>">
                <span class="icon-circle tone-mint"><?= icon('mail') ?></span>
                <span><small>E-mail</small><?= e($email) ?></span>
            </a>
        <?php endif; ?>
    </div>
</aside>
