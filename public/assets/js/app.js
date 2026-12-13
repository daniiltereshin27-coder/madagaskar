/* ТРЦ «Мадагаскар» — общий JS. Без библиотек. */
(function () {
  'use strict';

  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------- Появление блоков при скролле (каскад карточек по 60 мс) ---------- */
  function initReveal() {
    var items = document.querySelectorAll('.reveal');
    if (!items.length) return;
    if (reduceMotion || !('IntersectionObserver' in window)) {
      items.forEach(function (el) { el.classList.add('is-visible'); });
      return;
    }
    // Каскад внутри групп [data-reveal-group]
    document.querySelectorAll('[data-reveal-group]').forEach(function (group) {
      group.querySelectorAll('.reveal').forEach(function (el, i) {
        el.style.setProperty('--delay', Math.min(i, 8) * 60 + 'ms');
      });
    });
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          io.unobserve(entry.target);
        }
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    items.forEach(function (el) { io.observe(el); });
  }


  /* ---------- Шапка: тень при прилипании, поиск, бургер ---------- */
  function initHeader() {
    var header = document.querySelector('[data-header]');
    if (!header) return;
    var onScroll = function () { header.classList.toggle('is-stuck', window.scrollY > 60); };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    var toggle = header.querySelector('[data-search-toggle]');
    var panel = document.getElementById('header-search');
    if (toggle && panel) {
      toggle.addEventListener('click', function () {
        var open = panel.hidden;
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        if (open) panel.querySelector('input').focus();
      });
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !panel.hidden) { panel.hidden = true; toggle.setAttribute('aria-expanded', 'false'); toggle.focus(); }
      });
    }

    var menu = document.querySelector('[data-mobile-menu]');
    var burger = header.querySelector('[data-menu-toggle]');
    if (menu && burger) {
      var close = function () {
        menu.hidden = true; burger.setAttribute('aria-expanded', 'false'); document.body.classList.remove('is-locked');
      };
      burger.addEventListener('click', function () {
        menu.hidden = false; burger.setAttribute('aria-expanded', 'true'); document.body.classList.add('is-locked');
        menu.querySelector('[data-menu-close]').focus();
      });
      menu.addEventListener('click', function (e) {
        if (e.target === menu || e.target.closest('[data-menu-close]') || e.target.closest('a, [data-scheme-open]')) close();
      });
      document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !menu.hidden) { close(); burger.focus(); } });
    }
  }

  /* ---------- Модальные окна на <dialog> ---------- */
  function openModal(dialog) {
    if (!dialog || dialog.open) return;
    if (typeof dialog.showModal === 'function') dialog.showModal(); else dialog.setAttribute('open', '');
    document.body.classList.add('is-locked');
  }
  function initModals() {
    document.addEventListener('click', function (e) {
      var opener = e.target.closest('[data-modal-open]');
      if (opener) { e.preventDefault(); openModal(document.getElementById(opener.getAttribute('data-modal-open'))); }
      var closer = e.target.closest('[data-modal-close]');
      if (closer) closer.closest('dialog').close();
      // клик по подложке
      if (e.target.tagName === 'DIALOG' && e.target.open) e.target.close();
    });
    document.querySelectorAll('dialog.modal').forEach(function (d) {
      d.addEventListener('close', function () { document.body.classList.remove('is-locked'); });
    });
  }

  /* ---------- Окно «Схема ТРЦ»: виджет схемы этажей 2ГИС (без ключа API) ----------
     Как на текущем сайте: магазин отмечается только при создании виджета (options.initialFirm) — команды
     showFirm/focusOnFirm меняют карточку или камеру, но не ставят метку. Поэтому для каждого магазина свой
     виджет, и создаётся он заранее: на странице арендатора — сразу после загрузки, на остальных — когда
     курсор или палец оказывается на кнопке «на схеме». Скрытый виджет не может навести камеру на магазин,
     поэтому при первом показе его iframe перезагружается (файлы уже в кэше — это быстро; так же работает
     всплывающее окно на текущем сайте). Уже показанные виджеты переиспользуются. */
  function initScheme() {
    var dialog = document.getElementById('scheme-modal');
    if (!dialog) return;
    var floorButtons = dialog.querySelectorAll('[data-scheme-floor]');
    var tenantLine = dialog.querySelector('[data-scheme-tenant]');
    var stubTitle = dialog.querySelector('[data-scheme-stub-title]');
    var box = dialog.querySelector('[data-scheme-map]');
    var complexId = dialog.getAttribute('data-dgis-complex');
    var MAX_WIDGETS = 4;
    var widgets = {};   // ID магазина ('' — общая схема) → обёртка с iframe виджета
    var order = [];     // порядок создания — лишние удаляются, начиная со старых
    var queue = [], loaderState = 0; // 0 — не грузили, 1 — грузится, 2 — готов

    // Заглушка без ID комплекса: переключатель этажей меняет только подпись
    function setFloor(floor) {
      floorButtons.forEach(function (b) { b.setAttribute('aria-selected', String(b.getAttribute('data-scheme-floor') === floor)); });
      if (stubTitle) stubTitle.textContent = floor + ' этаж';
    }
    floorButtons.forEach(function (b) {
      b.addEventListener('click', function () { setFloor(b.getAttribute('data-scheme-floor')); });
    });

    function withLoader(fn) {
      if (loaderState === 2) { fn(); return; }
      queue.push(fn);
      if (loaderState === 1) return;
      loaderState = 1;
      var s = document.createElement('script');
      s.src = 'https://floors-widget.api.2gis.ru/loader.js';
      s.id = 'dg-floors-widget-loader'; // по этому id виджет находит адрес своих файлов
      s.onload = function () { loaderState = 2; queue.splice(0).forEach(function (f) { f(); }); };
      s.onerror = function () { loaderState = 0; queue.length = 0; };
      document.head.appendChild(s);
    }

    function prepare(firm, active) {
      if (!complexId) return;
      if (widgets[firm]) { if (active) activate(firm); return; }
      var wrap = document.createElement('div');
      wrap.className = 'scheme__widget';
      wrap.hidden = !active;
      widgets[firm] = wrap;
      order.push(firm);
      box.appendChild(wrap);
      withLoader(function () {
        if (!wrap.parentNode) return;
        window.DG.FloorsWidget.init({
          container: wrap, width: '100%', height: '100%',
          initData: { complexId: complexId, options: firm ? { initialFirm: firm } : {} }
        });
        if (!wrap.hidden && dialog.open) wrap.setAttribute('data-shown', '');
      });
      while (order.length > MAX_WIDGETS) {
        var old = order.shift();
        if (widgets[old] && widgets[old].hidden) { widgets[old].remove(); delete widgets[old]; } else { order.push(old); break; }
      }
      if (active) activate(firm);
    }

    function activate(firm) {
      Object.keys(widgets).forEach(function (k) { widgets[k].hidden = k !== firm; });
      var wrap = widgets[firm], frame = wrap.querySelector('iframe');
      if (frame && !wrap.hasAttribute('data-shown')) {
        wrap.setAttribute('data-shown', '');
        frame.src = frame.src; // виджет заново пришлёт «ready» и получит initData уже в видимом окне
      }
    }

    function firmOf(btn) { return btn.getAttribute('data-firm') || ''; }

    // Заранее — на странице арендатора сразу после загрузки страницы
    var preload = document.querySelector('[data-scheme-open][data-scheme-preload]');
    if (preload && complexId) {
      var start = function () { prepare(firmOf(preload), false); };
      if (document.readyState === 'complete') setTimeout(start, 300);
      else window.addEventListener('load', function () { setTimeout(start, 300); });
    }
    // …и на любой странице — как только пользователь потянулся к кнопке
    ['pointerover', 'touchstart', 'focusin'].forEach(function (type) {
      document.addEventListener(type, function (e) {
        var btn = e.target.closest && e.target.closest('[data-scheme-open]');
        if (btn) prepare(firmOf(btn), false);
      }, { passive: true });
    });

    document.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-scheme-open]');
      if (!btn) return;
      e.preventDefault();
      var floor = btn.getAttribute('data-floor') || '1';
      var tenant = btn.getAttribute('data-tenant');
      tenantLine.hidden = !tenant;
      if (tenant) tenantLine.textContent = tenant;
      setFloor(/^[1-4]$/.test(floor) ? floor : '1');
      openModal(dialog);
      prepare(firmOf(btn), true);
      if (window.mgGoal) window.mgGoal('open_scheme');
    });
  }

  /* ---------- Слайдер первого экрана: видео, автопрокрутка 7 с, пауза при наведении, точки, стрелки, свайп ---------- */
  function initHero() {
    var root = document.querySelector('[data-slider]');
    if (!root) return;
    var slides = root.querySelectorAll('.hero__slide');
    var dots = root.querySelectorAll('.hero__dot');
    var delay = Number(root.getAttribute('data-autoplay')) || 7000;
    var index = 0, timer = null, hover = false, paused = reduceMotion;
    if (paused) root.classList.add('is-paused');

    // Фоновое видео (первый слайд и его копия с текстом): грузим после первого рендера, ролик слайда — при первом показе;
    // играет только видимый. На мобильных и при reduced motion — только постер.
    var videos = root.querySelectorAll('.hero__video');
    var allowVideo = videos.length > 0 && !reduceMotion && window.matchMedia('(min-width: 768px)').matches &&
      !(navigator.connection && navigator.connection.saveData);
    var pageLoaded = false;
    function startVideo(slide) {
      var video = slide && slide.querySelector('.hero__video');
      if (!video || !allowVideo || !pageLoaded) return;
      if (!video.querySelector('source')) {
        [['webm', 'video/webm'], ['mp4', 'video/mp4']].forEach(function (s) {
          var src = video.getAttribute('data-src-' + s[0]);
          if (!src) return;
          var el = document.createElement('source');
          el.src = src; el.type = s[1];
          video.appendChild(el);
        });
        video.load();
        video.addEventListener('playing', function () { video.classList.add('is-playing'); }, { once: true });
        // Слайд с data-until-end показывает ролик целиком и переключается, когда он закончится
        if (slide.hasAttribute('data-until-end')) {
          video.loop = false;
          video.addEventListener('ended', function () {
            if (slides[index] === slide && !paused && !hover) go(index + 1);
          });
        }
      }
      if (slide.hasAttribute('data-until-end') && video.currentTime > 0) video.currentTime = 0;
      var p = video.play();
      if (p && p.catch) p.catch(function () {});
    }
    if (allowVideo) {
      window.addEventListener('load', function () { pageLoaded = true; startVideo(slides[index]); });
    }

    function go(i) {
      if (slides.length < 2) return;
      index = (i + slides.length) % slides.length;
      slides.forEach(function (s, n) {
        var on = n === index;
        s.classList.toggle('is-active', on);
        s.setAttribute('aria-hidden', String(!on));
        s.querySelectorAll('a').forEach(function (a) { a.tabIndex = on ? 0 : -1; });
      });
      dots.forEach(function (d, n) {
        d.classList.toggle('is-active', n === index);
        if (n === index) d.setAttribute('aria-current', 'true'); else d.removeAttribute('aria-current');
      });
      videos.forEach(function (v) { if (!slides[index].contains(v)) v.pause(); });
      startVideo(slides[index]);
      schedule();
    }
    function schedule() {
      clearTimeout(timer);
      if (paused || hover || slides.length < 2) return;
      var wait = delay, slide = slides[index];
      if (allowVideo && slide.hasAttribute('data-until-end')) {
        var v = slide.querySelector('.hero__video');
        // ждём конца ролика (событие ended), таймер — только страховка, если видео не загрузится
        wait = v && v.ended ? 1500 : Math.max(delay, 20000);
      }
      timer = setTimeout(function () { go(index + 1); }, wait);
    }

    dots.forEach(function (d, n) { d.addEventListener('click', function () { go(n); }); });
    var prev = root.querySelector('[data-slider-prev]'), next = root.querySelector('[data-slider-next]');
    if (prev) prev.addEventListener('click', function () { go(index - 1); });
    if (next) next.addEventListener('click', function () { go(index + 1); });
    var pause = root.querySelector('[data-slider-pause]');
    if (pause) pause.addEventListener('click', function () {
      paused = !paused;
      root.classList.toggle('is-paused', paused);
      pause.setAttribute('aria-label', paused ? 'Запустить прокрутку' : 'Остановить прокрутку');
      schedule();
    });
    root.addEventListener('mouseenter', function () { hover = true; schedule(); });
    root.addEventListener('mouseleave', function () { hover = false; schedule(); });
    root.addEventListener('focusin', function () { hover = true; schedule(); });
    root.addEventListener('focusout', function () { hover = false; schedule(); });

    // Свайп
    var x0 = null, y0 = null;
    root.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; y0 = e.touches[0].clientY; }, { passive: true });
    root.addEventListener('touchend', function (e) {
      if (x0 === null) return;
      var dx = e.changedTouches[0].clientX - x0, dy = e.changedTouches[0].clientY - y0;
      if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) go(index + (dx < 0 ? 1 : -1));
      x0 = null;
    }, { passive: true });

    document.addEventListener('visibilitychange', function () { if (document.hidden) clearTimeout(timer); else schedule(); });
    schedule();
  }

  /* ---------- Карусели на scroll-snap: стрелки листают на ширину видимой области ---------- */
  function initCarousels() {
    document.querySelectorAll('[data-carousel]').forEach(function (root) {
      var track = root.querySelector('[data-carousel-track]');
      var prev = root.querySelector('[data-carousel-prev]'), next = root.querySelector('[data-carousel-next]');
      var thumb = root.querySelector('[data-carousel-thumb]');
      function update() {
        var max = track.scrollWidth - track.clientWidth - 2;
        if (thumb && track.scrollWidth > 0) {
          var ratio = Math.min(1, track.clientWidth / track.scrollWidth);
          var pos = max > 0 ? Math.min(1, track.scrollLeft / max) : 0;
          thumb.style.width = (ratio * 100) + '%';
          thumb.style.transform = 'translateX(' + (pos * (1 / ratio - 1) * 100) + '%)';
        }
        if (prev) prev.disabled = track.scrollLeft <= 2;
        if (next) next.disabled = track.scrollLeft >= max;
        root.classList.toggle('is-static', max <= 0);
      }
      function step(dir) {
        var item = track.querySelector('.carousel__item');
        var gap = parseFloat(getComputedStyle(track).columnGap) || 0;
        var w = item ? item.getBoundingClientRect().width + gap : track.clientWidth;
        var per = Math.max(1, Math.floor((track.clientWidth - parseFloat(getComputedStyle(track).paddingLeft) * 2 + gap) / w));
        track.scrollBy({ left: dir * w * per, behavior: reduceMotion ? 'auto' : 'smooth' });
      }
      // Перетаскивание мышкой: зажать и потянуть; после отпускания — доводка до ближайшей карточки
      var drag = null;
      track.addEventListener('pointerdown', function (e) {
        if (e.pointerType !== 'mouse' || e.button !== 0 || root.classList.contains('is-static')) return;
        drag = { x: e.clientX, left: track.scrollLeft, moved: false, id: e.pointerId };
      });
      track.addEventListener('pointermove', function (e) {
        if (!drag) return;
        var dx = e.clientX - drag.x;
        if (!drag.moved && Math.abs(dx) < 6) return;
        if (!drag.moved) { drag.moved = true; track.classList.add('is-dragging'); track.setPointerCapture(drag.id); }
        track.scrollLeft = drag.left - dx;
      });
      function endDrag() {
        if (!drag) return;
        var moved = drag.moved;
        drag = null;
        if (!moved) return;
        var item = track.querySelector('.carousel__item');
        var gap = parseFloat(getComputedStyle(track).columnGap) || 0;
        var w = item ? item.getBoundingClientRect().width + gap : 1;
        var target = Math.round(track.scrollLeft / w) * w;
        track.classList.remove('is-dragging');
        track.scrollLeft = track.scrollLeft; // фиксируем позицию до возврата прилипания
        track.scrollTo({ left: target, behavior: reduceMotion ? 'auto' : 'smooth' });
        // клик, которым закончилось перетаскивание, — не переход по ссылке
        track.addEventListener('click', swallow, true);
        setTimeout(function () { track.removeEventListener('click', swallow, true); }, 0);
      }
      function swallow(ev) { ev.preventDefault(); ev.stopPropagation(); }
      track.addEventListener('pointerup', endDrag);
      track.addEventListener('pointercancel', endDrag);
      track.addEventListener('dragstart', function (e) { e.preventDefault(); });
      if (prev) prev.addEventListener('click', function () { step(-1); });
      if (next) next.addEventListener('click', function () { step(1); });
      track.addEventListener('scroll', update, { passive: true });
      window.addEventListener('resize', update);
      update();
    });
  }

  /* ---------- Табы (клавиатура: стрелки влево/вправо) ---------- */
  function initTabs() {
    document.querySelectorAll('[data-tabs]').forEach(function (list) {
      var tabs = Array.prototype.slice.call(list.querySelectorAll('[role="tab"]'));
      var all = list.parentElement.querySelector('[data-tabs-all]');
      function select(tab, focus) {
        tabs.forEach(function (t) {
          var on = t === tab;
          t.setAttribute('aria-selected', String(on));
          t.tabIndex = on ? 0 : -1;
          var panel = document.getElementById(t.getAttribute('aria-controls'));
          if (panel) {
            panel.hidden = !on;
            if (on) panel.querySelectorAll('.reveal').forEach(function (el) { el.classList.add('is-visible'); });
          }
        });
        if (all && tab.getAttribute('data-all-link')) {
          all.href = tab.getAttribute('data-all-link');
          all.firstChild.textContent = tab.getAttribute('data-all-label');
        }
        if (focus) tab.focus();
      }
      tabs.forEach(function (t, i) {
        t.addEventListener('click', function () { select(t); });
        t.addEventListener('keydown', function (e) {
          if (e.key === 'ArrowRight') select(tabs[(i + 1) % tabs.length], true);
          if (e.key === 'ArrowLeft') select(tabs[(i - 1 + tabs.length) % tabs.length], true);
        });
      });
    });
  }

  /* ---------- Фильтр каталога: на мобильных открывается кнопкой ---------- */
  function initFilter() {
    var btn = document.querySelector('[data-filter-toggle]');
    var form = document.querySelector('[data-filter]');
    if (!btn || !form) return;
    btn.addEventListener('click', function () {
      var open = !form.classList.contains('is-open');
      form.classList.toggle('is-open', open);
      btn.setAttribute('aria-expanded', String(open));
    });
    // Пустые параметры в адрес не пишем: /shops/?floor=2 вместо /shops/?floor=2&cat=&sort=az
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var params = new URLSearchParams(new FormData(form));
      var clean = new URLSearchParams();
      params.forEach(function (v, k) { if (v && !(k === 'sort' && v === 'az')) clean.append(k, v); });
      var q = clean.toString();
      window.location.href = form.getAttribute('action') + (q ? '?' + q : '');
    });
  }

  /* ---------- Поле загрузки файла: показываем имя выбранного файла ---------- */
  function initFileFields() {
    document.querySelectorAll('.file-field input[type="file"]').forEach(function (input) {
      input.addEventListener('change', function () {
        var field = input.closest('.file-field');
        var label = field.querySelector('[data-file-name]');
        var file = input.files && input.files[0];
        field.classList.toggle('has-file', !!file);
        if (label) label.textContent = file ? file.name : 'Выберите файл или перетащите сюда';
      });
    });
  }

  /* ---------- Карта на контактах: iframe грузим, только когда блок близко к экрану ---------- */
  function initLazyIframes() {
    var boxes = document.querySelectorAll('[data-lazy-iframe]');
    if (!boxes.length) return;
    function load(box) {
      if (box.querySelector('iframe')) return;
      var f = document.createElement('iframe');
      f.src = box.getAttribute('data-lazy-iframe');
      f.title = box.getAttribute('data-title') || '';
      f.loading = 'lazy';
      f.allowFullscreen = true;
      box.appendChild(f);
    }
    if (!('IntersectionObserver' in window)) { boxes.forEach(load); return; }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { if (en.isIntersecting) { load(en.target); io.unobserve(en.target); } });
    }, { rootMargin: '200px' });
    boxes.forEach(function (b) { io.observe(b); });
  }
  /* ---------- Формы заявок (data-form): маска телефона, проверка, отправка без перезагрузки, цель Метрики ---------- */
  function formatPhone(value) {
    var d = value.replace(/\D/g, '');
    if (!d) return '';
    if (d[0] === '8') d = '7' + d.slice(1);
    else if (d[0] !== '7') d = '7' + d;
    d = d.slice(0, 11);
    var out = '+7';
    if (d.length > 1) out += ' (' + d.slice(1, 4);
    if (d.length >= 4) out += ')';
    if (d.length > 4) out += ' ' + d.slice(4, 7);
    if (d.length > 7) out += '-' + d.slice(7, 9);
    if (d.length > 9) out += '-' + d.slice(9, 11);
    return out;
  }
  function initForms() {
    document.querySelectorAll('form[data-form] input[type="tel"]').forEach(function (input) {
      input.addEventListener('input', function () {
        var caretAtEnd = input.selectionStart === input.value.length;
        var formatted = formatPhone(input.value);
        if (formatted !== input.value && caretAtEnd) input.value = formatted;
      });
      input.addEventListener('blur', function () { input.value = formatPhone(input.value); });
    });

    document.querySelectorAll('form[data-form]').forEach(function (form) {
      var status = form.querySelector('.form-status');
      var button = form.querySelector('[type="submit"]');
      function show(ok, text) {
        if (!status) return;
        status.hidden = false;
        status.textContent = text;
        status.className = 'form-status span-2 form-status--' + (ok ? 'ok' : 'error');
      }
      form.addEventListener('submit', function (e) {
        e.preventDefault();
        var phone = form.querySelector('[type="tel"]');
        if (!form.checkValidity() || (phone && phone.value.replace(/\D/g, '').length < 11)) {
          var bad = form.querySelector(':invalid') || phone;
          show(false, bad && bad.type === 'checkbox' ? 'Нужно согласие на обработку персональных данных.' : (bad && bad.type === 'tel' ? 'Проверьте номер телефона.' : 'Заполните обязательные поля.'));
          if (bad) bad.focus();
          return;
        }
        button.disabled = true;
        fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' }, credentials: 'same-origin' })
          .then(function (r) { return r.json(); })
          .then(function (res) {
            show(res.ok, res.message);
            if (res.ok) {
              form.reset();
              if (window.mgGoal && form.getAttribute('data-goal')) window.mgGoal(form.getAttribute('data-goal'));
            }
          })
          .catch(function () { show(false, 'Не получилось отправить. Проверьте интернет или позвоните нам.'); })
          .then(function () { button.disabled = false; });
      });
    });

    // «Подробнее» в карточке рекламного формата: прокрутка к форме и выбор формата в списке
    document.querySelectorAll('[data-adv-format]').forEach(function (link) {
      link.addEventListener('click', function () {
        var select = document.querySelector('[data-adv-format-select]');
        if (!select) return;
        var name = link.getAttribute('data-adv-format');
        Array.prototype.forEach.call(select.options, function (o) { if (o.text === name) select.value = o.value || o.text; });
      });
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    initReveal();
    initHeader();
    initModals();
    initScheme();
    initHero();
    initCarousels();
    initTabs();
    initFilter();
    initFileFields();
    initLazyIframes();
    initForms();
  });
})();
