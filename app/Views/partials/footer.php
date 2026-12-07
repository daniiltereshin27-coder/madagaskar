<?php
/** Футер (тёмный): подписка, контакты, навигация, соцсети, «Задать вопрос». */
$phones = array_values(array_filter([setting('phone_main'), setting('phone_second')]));
?>
<footer class="site-footer">
    <div class="container">
        <section class="subscribe" aria-labelledby="subscribe-title">
            <picture class="subscribe__art" aria-hidden="true">
                <source media="(max-width: 1199px)" srcset="/assets/img/subscribe-butterfly-m.webp">
                <img src="/assets/img/subscribe-butterfly.webp" alt="" width="691" height="373" loading="lazy" decoding="async">
            </picture>
            <h2 class="subscribe__title" id="subscribe-title">Подписаться<br> на рассылку новостей</h2>
            <form class="subscribe__form" action="/forms/subscribe/" method="post" data-form="subscribe" data-goal="form_subscribe" novalidate>
                <?= partial('partials/forms/protect') ?>
                <div class="subscribe__row">
                    <label class="field field--icon is-pill subscribe__field">
                        <span class="visually-hidden">Ваш e-mail</span>
                        <input class="input input--pill" type="email" name="email" placeholder="Ваш e-mail" autocomplete="email" required>
                        <?= icon('mail') ?>
                    </label>
                    <button class="btn" type="submit">Подписаться</button>
                </div>
                <label class="check check--dark">
                    <input type="checkbox" name="consent" value="1" required>
                    <span class="check__box"><?= icon('check') ?></span>
                    <span>Согласен на обработку персональных данных и получение новостей. <a href="/privacy/">Политика</a></span>
                </label>
                <div class="form-status" role="status" hidden></div>
            </form>
        </section>

        <div class="footer-grid">
            <div class="footer-col footer-col--about">
                <?= partial('partials/logo', ['variant' => 'light']) ?>
                <p class="footer-line"><?= icon('map-pin') ?><span><?= e(setting('address')) ?><br><a class="footer-accent" href="/contacts/#route" data-goal="click_route">Как добраться</a></span></p>
                <p class="footer-line"><?= icon('clock') ?><span>Ежедневно с <?= e(setting('hours_open')) ?> до <?= e(setting('hours_close')) ?></span></p>
            </div>
            <nav class="footer-col" aria-label="Разделы">
                <ul class="footer-nav">
                    <?php foreach (array_slice(site_menu(), 0, 5) as [$title, $href]): ?>
                        <li><a href="<?= e($href) ?>"><?= e($title) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </nav>
            <nav class="footer-col" aria-label="Покупателям">
                <ul class="footer-nav">
                    <li><a href="/services/">Услуги</a></li>
                    <li><a href="/contacts/">Контакты</a></li>
                    <li><a href="/contacts/#parking">Парковка</a></li>
                    <li><a href="<?= e(setting('url_kino')) ?>" target="_blank" rel="noopener" data-goal="click_kino">Кино</a></li>
                    <li><a href="<?= e(setting('url_reklama')) ?>" target="_blank" rel="noopener" data-goal="click_reklama">Реклама</a></li>
                    <li><a href="/tenant/" data-goal="click_rent_button">Аренда</a></li>
                </ul>
            </nav>
            <div class="footer-col footer-col--contacts">
                <?php foreach ($phones as $phone): ?>
                    <a class="footer-phone" href="<?= e(phone_href($phone)) ?>" data-goal="click_phone"><?= icon('phone') ?><?= e($phone) ?></a>
                <?php endforeach; ?>
                <a class="footer-line footer-line--link" href="mailto:<?= e(setting('email')) ?>"><?= icon('mail') ?><?= e(setting('email')) ?></a>
                <ul class="socials socials--light">
                    <?php foreach (site_socials() as [$code, $label, $url]): ?>
                        <li><a class="social" href="<?= e($url) ?>" target="_blank" rel="noopener" aria-label="<?= e($label) ?>" data-goal="click_social" data-goal-param="<?= e($code) ?>"><?= icon($code) ?></a></li>
                    <?php endforeach; ?>
                </ul>
                <button type="button" class="btn btn--ghost footer-ask" data-modal-open="question-modal">Задать вопрос</button>
            </div>
        </div>

        <div class="footer-bottom">
            <p>2007–<?= date('Y') ?> © Все права защищены — ТРЦ «Мадагаскар»</p>
            <a href="/privacy/">Политика обработки персональных данных</a>
            <p>Сделано в Allerhand</p>
        </div>
    </div>
</footer>

<?= partial('partials/scheme-modal') ?>

<dialog class="modal" id="question-modal" aria-labelledby="question-modal-title">
    <div class="modal__box modal__box--sm">
        <button type="button" class="modal__close" data-modal-close><?= icon('x', 'icon-lg') ?><span class="visually-hidden">Закрыть</span></button>
        <h2 class="modal__title" id="question-modal-title">Задайте нам вопрос</h2>
        <p class="muted modal__lead">Ответим в рабочее время по телефону или на e-mail.</p>
        <?= partial('partials/forms/question') ?>
    </div>
</dialog>
