/*
 * Цели Яндекс Метрики — все хуки в одном файле.
 * Клики: элементы с data-goal="click_phone|click_email|click_rent_button|click_kino|click_route|click_social|download_mediakit"
 *        (data-goal-param — уточнение, например соцсеть или место кнопки).
 * Формы: цель из data-goal формы (form_question, form_subscribe, form_video_greeting, form_lottery, form_rent, form_advertising)
 *        отправляется после успешной отправки — вызывает app.js через mgGoal().
 * Остальные: open_scheme (окно схемы, app.js), search_use (отправка любой формы поиска).
 * Проверка: откройте сайт с ?_ym_debug=1 — цели видны в консоли.
 */
(function () {
  'use strict';
  var id = document.body && document.body.getAttribute('data-metrika');

  // При смене фильтра документ не перезагружается.
  window.mgPageView = function () {
    if (id && typeof window.ym === 'function') {
      window.ym(Number(id), 'hit', location.href, { title: document.title });
    }
  };

  window.mgGoal = function (name, params) {
    if (id && typeof window.ym === 'function') {
      window.ym(Number(id), 'reachGoal', name, params || {});
    }
  };

  document.addEventListener('click', function (e) {
    var el = e.target.closest('[data-goal]');
    if (!el || el.tagName === 'FORM') return;
    var param = el.getAttribute('data-goal-param');
    window.mgGoal(el.getAttribute('data-goal'), param ? { target: param } : undefined);
  });

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (form.matches('[role="search"], [data-search-form]')) {
      var q = form.querySelector('[name="q"]');
      window.mgGoal('search_use', q ? { query: q.value.slice(0, 100) } : undefined);
    }
  });
})();
