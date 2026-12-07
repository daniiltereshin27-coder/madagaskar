<?php
/** Футер: полная версия (колонки, подписка, «Задайте вопрос») — шаг 2. Пока каркас. */
?>
<footer class="site-footer" style="margin-top:var(--section-gap);background:var(--dark);color:#fff;padding:40px 0">
    <div class="container" style="display:flex;justify-content:space-between;gap:24px;flex-wrap:wrap;align-items:center">
        <?= partial('partials/logo', ['variant' => 'light']) ?>
        <p class="text-sm" style="color:#A9ADB4">2007–<?= date('Y') ?> © ТРЦ «Мадагаскар» · Сделано в Allerhand</p>
    </div>
</footer>
