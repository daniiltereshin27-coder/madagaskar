/* Цели Яндекс Метрики. Все хуки — здесь (13 целей по ТЗ подключаются на шаге 4). */
(function () {
  'use strict';
  var id = document.body && document.body.getAttribute('data-metrika');

  window.mgGoal = function (name, params) {
    if (id && typeof window.ym === 'function') {
      window.ym(Number(id), 'reachGoal', name, params || {});
    }
  };
})();
