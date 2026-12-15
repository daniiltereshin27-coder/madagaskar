/* ТРЦ «Мадагаскар» — общий JS. Без библиотек. */
(function () {
  'use strict';

  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // При возврате на середину страницы WebKit может сместить снимок на величину
  // прокрутки. Оставляем шапку на месте и показываем уже восстановленный список.
  window.addEventListener('pagereveal', function (e) {
    if (!e.viewTransition || window.scrollY <= 0) return;
    e.viewTransition.skipTransition();
    var main = document.querySelector('main');
    if (!reduceMotion && main && main.animate) {
      main.animate({ opacity: [0.76, 1] }, { duration: 180, easing: 'ease-out' });
    }
  });

  /* ---------- Появление блоков при скролле (каскад карточек по 60 мс) ---------- */
  function initReveal() {
    var items = document.querySelectorAll('.reveal:not([data-results] *)');
    if (!items.length) return;
    if (reduceMotion || !('IntersectionObserver' in window)) {
      items.forEach(function (el) { el.classList.add('is-visible'); });
      return;
    }
    // На телефоне показываем карточки чуть до входа в экран, с короткой задержкой.
    var mobile = window.matchMedia('(max-width: 767px)').matches;
    document.querySelectorAll('[data-reveal-group]:not([data-results] *)').forEach(function (group) {
      group.querySelectorAll('.reveal').forEach(function (el, i) {
        el.style.setProperty('--delay', (mobile ? Math.min(i, 3) * 40 : Math.min(i, 8) * 60) + 'ms');
      });
    });
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          io.unobserve(entry.target);
        }
      });
    }, { rootMargin: mobile ? '160px 0px' : '0px 0px -8% 0px', threshold: 0.08 });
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
        if (e.key === 'Escape' && !panel.hidden && (!menu || menu.hidden)) { panel.hidden = true; toggle.setAttribute('aria-expanded', 'false'); toggle.focus(); }
      });
    }

    var menu = document.querySelector('[data-mobile-menu]');
    var burger = header.querySelector('[data-menu-toggle]');
    if (menu && burger) {
      var desktop = window.matchMedia('(min-width: 1200px)');
      var background = [];
      var close = function () {
        if (menu.hidden) return;
        menu.hidden = true; burger.setAttribute('aria-expanded', 'false'); document.body.classList.remove('is-locked');
        background.forEach(function (el) { el.removeAttribute('inert'); });
        background = [];
        if (!desktop.matches) burger.focus({ preventScroll: true });
      };
      burger.addEventListener('click', function () {
        background = document.querySelectorAll('body > :not([data-mobile-menu], script, [inert])');
        background.forEach(function (el) { el.setAttribute('inert', ''); });
        menu.hidden = false; burger.setAttribute('aria-expanded', 'true'); document.body.classList.add('is-locked');
        menu.querySelector('.mobile-menu__panel').scrollTop = 0;
        menu.querySelector('[data-menu-close]').focus({ preventScroll: true });
      });
      menu.addEventListener('click', function (e) {
        // При переходе оставляем меню поверх старой страницы до появления новой.
        var link = e.target.closest('a');
        if (link && !link.target && link.origin === location.origin &&
            (!link.hash || link.pathname !== location.pathname || link.search !== location.search)) return;
        if (link || e.target === menu || e.target.closest('[data-menu-close], [data-scheme-open]')) close();
      });
      window.addEventListener('pageshow', function (e) { if (e.persisted && !menu.hidden) close(); });
      desktop.addEventListener('change', function () { if (desktop.matches) close(); });
      document.addEventListener('keydown', function (e) {
        if (menu.hidden) return;
        if (e.key === 'Escape') { close(); return; }
        if (e.key !== 'Tab') return;
        var items = menu.querySelectorAll('a[href], button:enabled');
        // Safari может пропускать ссылки при навигации с клавиатуры.
        var index = Array.prototype.indexOf.call(items, document.activeElement);
        var next = index < 0 ? 0 : (index + (e.shiftKey ? -1 : 1) + items.length) % items.length;
        e.preventDefault();
        items[next].focus();
      });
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

  /* 2ГИС создаём в открытом окне. Для арендатора без метки открываем его этаж. */
  function initScheme() {
    var dialog = document.getElementById('scheme-modal');
    if (!dialog) return;
    var floorButtons = dialog.querySelectorAll('[data-scheme-floor]');
    var tenantLine = dialog.querySelector('[data-scheme-tenant]');
    var stubTitle = dialog.querySelector('[data-scheme-stub-title]');
    var box = dialog.querySelector('[data-scheme-map]');
    var complexId = dialog.getAttribute('data-dgis-complex');
    var MAX_WIDGETS = 4;
    var widgets = Object.create(null);
    var order = [];     // порядок создания — лишние удаляются, начиная со старых
    var loader, selectedFirm, selectedFloor;

    // Заглушка без ID комплекса: переключатель этажей меняет только подпись
    function setFloor(floor) {
      floorButtons.forEach(function (b) { b.setAttribute('aria-selected', String(b.getAttribute('data-scheme-floor') === floor)); });
      if (stubTitle) stubTitle.textContent = floor + ' этаж';
    }
    floorButtons.forEach(function (b) {
      b.addEventListener('click', function () { setFloor(b.getAttribute('data-scheme-floor')); });
    });

    function selectPlace(api, firm, floor, compact) {
      if (!api) return;
      if (!firm) {
        api.showFloor(floor);
      } else if (compact && api.focusOnFirm && api.highlightObjects) {
        // На узкой схеме карточка 2ГИС закрывает весь план. Покажем само место.
        api.focusOnFirm(firm);
        api.highlightObjects([firm]);
      } else {
        api.showFirm(firm);
      }
    }

    function showWidget(firm, floor) {
      if (!complexId) return;
      selectedFirm = firm;
      selectedFloor = floor;
      if (!loader) {
        loader = document.createElement('script');
        loader.src = 'https://floors-widget.api.2gis.ru/loader.js';
        loader.id = 'dg-floors-widget-loader';
        loader.onload = function () {
          if (dialog.open) showWidget(selectedFirm, selectedFloor);
        };
        loader.onerror = function () {
          loader.remove();
          loader = null; // при следующем открытии можно повторить запрос
        };
        document.head.appendChild(loader);
        return;
      }
      if (!window.DG || !window.DG.FloorsWidget) return;
      var compact = box.clientWidth < 640;
      var key = firm ? (compact ? 'place-' : 'firm-') + firm : 'floor-' + floor;
      Object.keys(widgets).forEach(function (k) { widgets[k].wrap.hidden = k !== key; });
      if (widgets[key]) {
        // Посетитель мог вручную сменить этаж или выбрать другой магазин.
        selectPlace(widgets[key].api, firm, floor, compact);
        return;
      }
      var wrap = document.createElement('div');
      wrap.className = 'scheme__widget';
      box.appendChild(wrap);
      var options = { initialFloor: floor };
      if (firm) options = compact ? { initialFloor: floor, hideDashboard: true } : { initialFirm: firm };
      var widget = window.DG.FloorsWidget.init({
        container: wrap, width: '100%', height: '100%',
        initData: { complexId: complexId, options: options }
      });
      if (firm && compact) selectPlace(widget, firm, floor, compact);
      widgets[key] = { wrap: wrap, api: widget };
      order.push(key);
      if (order.length > MAX_WIDGETS) {
        var old = order.shift();
        widgets[old].wrap.remove();
        delete widgets[old];
      }
    }

    document.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-scheme-open]');
      if (!btn) return;
      e.preventDefault();
      var floor = btn.getAttribute('data-floor');
      if (!/^[1-4]$/.test(floor)) floor = '1';
      var tenant = btn.getAttribute('data-tenant');
      tenantLine.hidden = !tenant;
      if (tenant) tenantLine.textContent = tenant;
      setFloor(floor);
      openModal(dialog);
      showWidget(btn.getAttribute('data-firm') || '', floor);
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
    var index = 0, requested = 0, timer, preloadTimer, hover = false, focused = false, paused = reduceMotion;
    if (paused) root.classList.add('is-paused');

    // На любой ширине сначала показываем постер. При экономии трафика или
    // сокращении движения оставляем запуск видео пользователю.
    var videos = root.querySelectorAll('.hero__video');
    var play = root.querySelector('[data-video-play]');
    var allowVideo = !reduceMotion && !(navigator.connection && navigator.connection.saveData);
    var pageLoaded = false, inView = !('IntersectionObserver' in window);
    function startVideo(slide) {
      var video = slide && slide.querySelector('.hero__video');
      if (play) play.hidden = !video || allowVideo;
      if (!video || !allowVideo || !pageLoaded || !inView || document.hidden) return;
      if (!video.querySelector('source')) {
        video.muted = true;
        video.playsInline = true;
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
            if (slides[index] === slide && !paused && !hover && !focused) go(index + 1);
          });
        }
      }
      if (video.ended) video.currentTime = 0;
      var p = video.play();
      if (p && p.catch) p.catch(function (error) {
        // Браузер может потребовать касания даже для видео без звука.
        if (error.name !== 'NotAllowedError' || slide !== slides[index] || !video.paused) return;
        allowVideo = false;
        if (play) play.hidden = false;
        schedule();
      });
    }
    function syncMedia() {
      if (!inView || document.hidden) {
        videos.forEach(function (video) { video.pause(); });
      } else {
        startVideo(slides[index]);
      }
      schedule();
    }
    if (play) play.addEventListener('click', function () {
      allowVideo = true;
      pageLoaded = true;
      syncMedia();
    });
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (entries) {
        inView = entries[0].isIntersecting;
        syncMedia();
      }).observe(root);
    }
    window.addEventListener('load', function () { pageLoaded = true; syncMedia(); });
    document.addEventListener('visibilitychange', syncMedia);

    // Скрытый баннер не участвует в первой загрузке. Сохраняем предыдущий кадр
    // до готовности нового, в том числе при нескольких быстрых свайпах подряд.
    function prepareSlide(n) {
      var slide = slides[n];
      var template = slide.querySelector('template[data-slide-images]');
      if (template) template.replaceWith(template.content);
      return slide.querySelector('img.hero__media');
    }
    function go(i) {
      if (slides.length < 2) return;
      var target = (i + slides.length) % slides.length;
      clearTimeout(timer);
      clearTimeout(preloadTimer);
      requested = target;
      var img = prepareSlide(target);
      if (img && !img.naturalWidth && img.decode) {
        img.decode().then(function () {
          if (requested === target && index !== target) show(target);
        }).catch(function () {
          // Ошибка сети у баннера не должна оставлять пустой экран.
          if (requested !== target) return;
          requested = index;
          schedule();
        });
        return;
      }
      show(target);
    }
    function show(target) {
      index = target;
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
      videos.forEach(function (v) {
        if (slides[index].contains(v)) return;
        v.pause();
        if (v.closest('[data-until-end]') && v.currentTime > 0) v.currentTime = 0;
      });
      startVideo(slides[index]);
      schedule();
    }
    function schedule() {
      clearTimeout(timer);
      clearTimeout(preloadTimer);
      if (paused || hover || focused || slides.length < 2 || !inView || document.hidden) return;
      var wait = delay, slide = slides[index];
      if (allowVideo && slide.hasAttribute('data-until-end')) {
        var v = slide.querySelector('.hero__video');
        // ждём конца ролика (событие ended), таймер — только страховка, если видео не загрузится
        wait = v && v.ended ? 1500 : Math.max(delay, 20000);
      }
      preloadTimer = setTimeout(function () { prepareSlide((index + 1) % slides.length); }, Math.max(0, wait - 1800));
      timer = setTimeout(function () { go(index + 1); }, wait);
    }

    dots.forEach(function (d, n) { d.addEventListener('click', function () { go(n); }); });
    var prev = root.querySelector('[data-slider-prev]'), next = root.querySelector('[data-slider-next]');
    if (prev) prev.addEventListener('click', function () { go(requested - 1); });
    if (next) next.addEventListener('click', function () { go(requested + 1); });
    var pause = root.querySelector('[data-slider-pause]');
    if (pause && paused) pause.setAttribute('aria-label', 'Запустить прокрутку');
    if (pause) pause.addEventListener('click', function () {
      paused = !paused;
      if (!paused) focused = false;
      root.classList.toggle('is-paused', paused);
      pause.setAttribute('aria-label', paused ? 'Запустить прокрутку' : 'Остановить прокрутку');
      schedule();
    });
    // Касание тоже генерирует mouseenter и может оставить фокус на кнопке.
    root.addEventListener('pointerenter', function (e) {
      if (e.pointerType === 'mouse') { hover = true; schedule(); }
    });
    root.addEventListener('pointerleave', function (e) {
      if (e.pointerType === 'mouse') { hover = false; schedule(); }
    });
    root.addEventListener('focusin', function (e) {
      focused = e.target.matches('input, :focus-visible');
      schedule();
    });
    root.addEventListener('focusout', function () { focused = false; schedule(); });

    // Свайп
    var x0 = null, y0 = null;
    root.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; y0 = e.touches[0].clientY; }, { passive: true });
    root.addEventListener('touchend', function (e) {
      if (x0 === null) return;
      var dx = e.changedTouches[0].clientX - x0, dy = e.changedTouches[0].clientY - y0;
      if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) go(requested + (dx < 0 ? 1 : -1));
      x0 = null;
    }, { passive: true });

    syncMedia();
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
        if (tab.getAttribute('aria-selected') === 'true') return;
        tabs.forEach(function (t) {
          var on = t === tab;
          t.setAttribute('aria-selected', String(on));
          t.tabIndex = on ? 0 : -1;
          var panel = document.getElementById(t.getAttribute('aria-controls'));
          if (panel) {
            panel.hidden = !on;
            if (on) {
              panel.querySelectorAll('.reveal').forEach(function (el) { el.classList.add('is-visible'); });
              if (!reduceMotion && panel.animate) panel.animate({ opacity: [0.45, 1] }, { duration: 190, easing: 'ease-out' });
            }
          }
        });
        if (all && tab.getAttribute('data-all-link')) {
          all.href = tab.getAttribute('data-all-link');
          all.firstChild.textContent = tab.getAttribute('data-all-label');
        }
        if (focus) tab.focus({ preventScroll: true });
        var edge = tab.getBoundingClientRect(), bounds = list.getBoundingClientRect();
        var dx = edge.left < bounds.left ? edge.left - bounds.left : Math.max(0, edge.right - bounds.right);
        if (dx) list.scrollBy({ left: dx, behavior: reduceMotion ? 'auto' : 'smooth' });
      }
      tabs.forEach(function (t, i) {
        t.addEventListener('click', function () { select(t); });
        t.addEventListener('keydown', function (e) {
          if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') e.preventDefault();
          if (e.key === 'ArrowRight') select(tabs[(i + 1) % tabs.length], true);
          if (e.key === 'ArrowLeft') select(tabs[(i - 1 + tabs.length) % tabs.length], true);
        });
      });
    });
  }

  /* ---------- Акции, этажи и каталоги: обновляем выдачу по обычным ссылкам ---------- */
  function initListings() {
    var results = document.querySelector('[data-results]');
    if (!results) return;
    var form = document.querySelector('[data-filter]');
    var btn = document.querySelector('[data-filter-toggle]');
    if (form && btn) {
      btn.addEventListener('click', function () {
        var open = form.closest('.filter-panel').classList.toggle('is-open');
        btn.setAttribute('aria-expanded', String(open));
      });
    }
    if (!window.fetch || !window.AbortController || !results.replaceChildren) return;

    var current = location.pathname + location.search;
    var pending, pendingPath;
    function updateControls(page) {
      var selected = page.querySelector('.page-head .chips-row [aria-current]');
      document.querySelectorAll('.page-head .chips-row a').forEach(function (link) {
        var on = selected && link.getAttribute('href') === selected.getAttribute('href');
        if (on) link.setAttribute('aria-current', 'true');
        else link.removeAttribute('aria-current');
        link.classList.toggle('is-active', !!on);
      });
      if (form) {
        var nextForm = page.querySelector('[data-filter]');
        form.querySelectorAll('input[type="radio"]').forEach(function (radio) {
          radio.checked = radio.value === nextForm.elements[radio.name].value;
        });
        // У тематик меняется и количество мест на выбранном этаже.
        var categories = nextForm.elements.cat;
        var category = categories.value;
        form.elements.cat.replaceChildren(...categories.childNodes);
        form.elements.cat.value = category;
        form.elements.sort.value = nextForm.elements.sort.value;
        var reset = form.querySelector('.filter__reset'), nextReset = nextForm.querySelector('.filter__reset');
        if (!reset && nextReset) form.querySelector('.filter__actions').append(nextReset);
        if (reset && !nextReset) reset.remove();
      }
      if (results.dataset.results === 'floors') {
        document.querySelector('.page-head .page-head__row').replaceWith(page.querySelector('.page-head__row'));
        document.querySelector('.breadcrumbs').replaceWith(page.querySelector('.breadcrumbs'));
      }
      var meta = 'title, link[rel="canonical"], meta[name="robots"], meta[property="og:title"], meta[property="og:url"], script[type="application/ld+json"]';
      document.head.querySelectorAll(meta).forEach(function (el) { el.remove(); });
      document.head.append(...page.querySelectorAll(meta));
    }

    function showResults(next) {
      var previous = results.querySelector('.results-previous');
      if (previous) previous.remove();
      if (reduceMotion || !results.animate) {
        results.replaceChildren(...next.childNodes);
        return;
      }

      // Меняется только список. Прежние карточки закрывают новые до начала перехода.
      var footer = document.querySelector('.site-footer');
      var oldTop = footer.getBoundingClientRect().top;
      var visibleHeight = Math.max(0, innerHeight - results.getBoundingClientRect().top);
      previous = document.createElement('div');
      previous.className = 'results-previous';
      previous.style.height = visibleHeight + 'px';
      previous.setAttribute('inert', '');
      previous.setAttribute('aria-hidden', 'true');
      previous.append(...results.childNodes);
      results.replaceChildren(...next.childNodes, previous);
      var timing = { duration: 200, easing: 'ease-in-out' };
      previous.animate({ opacity: [1, 0] }, timing).onfinish = function () { previous.remove(); };
      var newTop = footer.getBoundingClientRect().top;
      if (newTop < innerHeight && newTop < oldTop) footer.animate({ opacity: [0, 1] }, timing);
    }

    async function load(path, fromHistory) {
      if (pending) pending.abort();
      var request = pending = new AbortController();
      pendingPath = path;
      results.setAttribute('aria-busy', 'true');
      try {
        var response = await fetch(path, { signal: request.signal });
        if (!response.ok || response.redirected) throw new Error('Unexpected listing response');
        var template = document.createElement('template');
        template.innerHTML = await response.text();
        var page = template.content;
        var source = page.querySelector('[data-results="' + results.dataset.results + '"]');
        if (!source) throw new Error('Missing results');
        // Подготавливаем первые изображения, не задерживая показ из-за медленной сети.
        var next = document.importNode(source, true);
        var images = Array.from(next.querySelectorAll('img')).slice(0, innerWidth < 768 ? 2 : 4);
        var ready = images.map(function (img) {
          img.loading = 'eager';
          if (img.decode) return img.decode().catch(function () {});
        });
        await Promise.race([Promise.all(ready), new Promise(function (done) { setTimeout(done, 300); })]);
        if (request.signal.aborted) return;
        updateControls(page);
        showResults(next);
        if (!fromHistory && path !== location.pathname + location.search) history.pushState(null, '', path);
        if (current !== path && window.mgPageView) window.mgPageView();
        current = path;
      } catch (error) {
        if (!request.signal.aborted) location.assign(path);
      } finally {
        if (request === pending) {
          pending = null;
          results.removeAttribute('aria-busy');
        }
      }
    }

    document.querySelector('main').addEventListener('click', function (e) {
      var link = e.target.closest('.page-head .chips-row a, .filter__reset, [data-results="catalog"] .empty a');
      if (!link || link.target || link.origin !== location.origin || e.defaultPrevented ||
          e.button || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
      e.preventDefault();
      var path = link.pathname + link.search;
      if (path !== current || pending || form) load(path, false);
    });
    window.addEventListener('popstate', function () {
      var path = location.pathname + location.search;
      if (path !== current || pending) load(path, true);
    });
    if (!form) return;

    function applyFilters() {
      var clean = new URLSearchParams();
      new FormData(form).forEach(function (v, k) { if (v && !(k === 'sort' && v === 'az')) clean.append(k, v); });
      var q = clean.toString();
      var path = form.getAttribute('action') + (q ? '?' + q : '');
      // «Применить» сразу после выбора не должно повторять тот же запрос.
      if (path !== (pending ? pendingPath : current)) load(path, false);
    }

    form.addEventListener('change', applyFilters);
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      applyFilters();
      if (btn && btn.getClientRects().length && btn.getAttribute('aria-expanded') === 'true') {
        btn.click();
        btn.focus({ preventScroll: true });
        btn.scrollIntoView({ block: 'nearest' });
      }
    });
  }

  /* ---------- Поле загрузки файла: показываем имя выбранного файла ---------- */
  function initFileFields() {
    document.querySelectorAll('.file-field input[type="file"]').forEach(function (input) {
      var field = input.closest('.file-field');
      var label = field.querySelector('[data-file-name]');
      var placeholder = label && label.textContent;
      function syncFile() {
        var file = input.files && input.files[0];
        field.classList.toggle('has-file', !!file);
        if (label) label.textContent = file ? file.name : placeholder;
      }
      input.addEventListener('change', syncFile);
      if (input.form) input.form.addEventListener('reset', function () {
        // Событие reset приходит до очистки поля браузером.
        queueMicrotask(syncFile);
      });
    });
  }

  function initContactMap() {
    var box = document.querySelector('[data-map-src]');
    if (!box) return;
    var button = box.querySelector('[data-map-show]');
    button.hidden = false;
    button.addEventListener('click', function () {
      var frame = document.createElement('iframe');
      frame.src = box.getAttribute('data-map-src');
      frame.title = box.getAttribute('data-title');
      frame.allowFullscreen = true;
      box.appendChild(frame);
      button.hidden = true;
      box.classList.add('is-open');
      frame.focus();
    }, { once: true });
  }

  // У нативного lazy запас до экрана может превышать высоту страницы.
  function initNearbyImages() {
    var templates = document.querySelectorAll('template[data-nearby-image]');
    if (!templates.length) return;
    function load(t) { t.replaceWith(t.content); }
    if (!('IntersectionObserver' in window)) { templates.forEach(load); return; }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        io.unobserve(entry.target);
        load(entry.target.querySelector('template'));
      });
    }, { rootMargin: '350px 0px' });
    templates.forEach(function (t) { io.observe(t.parentElement); });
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
      input.addEventListener('input', function (e) {
        if (input.selectionStart !== input.value.length) return;
        // При стирании не возвращаем скобку, пробелы и дефисы под курсор.
        var formatted = /^delete/.test(e.inputType) ? input.value.replace(/\D+$/, '') : formatPhone(input.value);
        if (formatted !== input.value) input.value = formatted;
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
    initListings();
    initFileFields();
    initContactMap();
    initNearbyImages();
    initForms();
  });
})();
