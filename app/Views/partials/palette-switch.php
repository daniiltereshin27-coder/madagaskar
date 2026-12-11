<?php
/**
 * Временный переключатель палитры: «Сейчас» / «Под логотип». Выбор запоминается в браузере
 * (localStorage), ссылка с ?palette=brand или ?palette=current сразу включает нужную.
 * Отключается в config/config.php: 'palette_preview' => false. После выбора палитры — удалить.
 */
?>
<div class="palette-switch" role="group" aria-label="Цветовая палитра сайта">
    <span class="palette-switch__label">Цвета:</span>
    <button type="button" data-palette-set="current">Сейчас</button>
    <button type="button" data-palette-set="brand">Под логотип</button>
</div>
<script>
(function () {
  var root = document.documentElement, btns = document.querySelectorAll('[data-palette-set]');
  function mark() { var p = root.dataset.palette || 'current'; btns.forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.paletteSet === p ? 'true' : 'false'); }); }
  btns.forEach(function (b) {
    b.addEventListener('click', function () {
      var p = b.dataset.paletteSet;
      if (p === 'brand') root.dataset.palette = 'brand'; else delete root.dataset.palette;
      try { localStorage.setItem('palette', p); } catch (e) {}
      mark();
    });
  });
  mark();
})();
</script>
