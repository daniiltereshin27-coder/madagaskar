/* Админка: визуальный редактор, повторяющиеся строки, превью загрузок, мелкие удобства. Без зависимостей. */
(function () {
  'use strict';
  const $$ = (sel, root) => Array.from((root || document).querySelectorAll(sel));
  const sprite = (document.querySelector('use') || { getAttribute: () => '' }).getAttribute('href').split('#')[0];

  // ---------- Мобильное меню
  const burger = document.querySelector('[data-adm-menu]');
  const side = document.getElementById('adm-side');
  if (burger && side) {
    burger.addEventListener('click', () => {
      const open = side.classList.toggle('is-open');
      burger.setAttribute('aria-expanded', String(open));
    });
    document.addEventListener('click', (e) => {
      if (side.classList.contains('is-open') && !side.contains(e.target) && !burger.contains(e.target)) {
        side.classList.remove('is-open');
        burger.setAttribute('aria-expanded', 'false');
      }
    });
  }

  // ---------- Список: клик по строке открывает запись, фильтры применяются сразу
  $$('tr[data-href]').forEach((tr) => {
    tr.addEventListener('click', (e) => {
      if (e.target.closest('a, button, input, label')) return;
      window.location.href = tr.dataset.href;
    });
  });
  $$('[data-autosubmit]').forEach((s) => s.addEventListener('change', () => s.form.submit()));

  // ---------- Подтверждение удаления
  $$('[data-confirm]').forEach((b) => b.addEventListener('click', (e) => {
    if (!window.confirm(b.dataset.confirm)) e.preventDefault();
    else window.__admSubmitting = true;
  }));

  // ---------- Визуальный редактор (contenteditable + исходный HTML в textarea)
  try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (e) { /* старые браузеры */ }
  $$('[data-editor]').forEach((ed) => {
    const area = ed.querySelector('.adm-editor__area');
    const code = ed.querySelector('textarea');
    area.innerHTML = code.value;
    const sync = () => { if (!ed.classList.contains('is-source')) code.value = area.innerHTML; };
    area.addEventListener('input', sync);
    // Вставка из Word/сайтов — только текст с абзацами
    area.addEventListener('paste', (e) => {
      const html = e.clipboardData && e.clipboardData.getData('text/plain');
      if (html === undefined) return;
      e.preventDefault();
      const paragraphs = html.split(/\r?\n\s*\r?\n/).map((p) => p.trim()).filter(Boolean)
        .map((p) => '<p>' + p.replace(/[&<>]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c])).replace(/\r?\n/g, '<br>') + '</p>');
      document.execCommand('insertHTML', false, paragraphs.join('') || '');
      sync();
    });
    ed.querySelectorAll('[data-cmd]').forEach((btn) => {
      btn.addEventListener('mousedown', (e) => e.preventDefault()); // не терять выделение
      btn.addEventListener('click', () => {
        const cmd = btn.dataset.cmd;
        if (cmd === 'source') {
          const toSource = !ed.classList.contains('is-source');
          if (toSource) { code.value = area.innerHTML; } else { area.innerHTML = code.value; }
          ed.classList.toggle('is-source', toSource);
          code.hidden = !toSource;
          area.hidden = toSource;
          ed.querySelectorAll('[data-cmd]:not([data-cmd=source])').forEach((b) => { b.disabled = toSource; });
          return;
        }
        area.focus();
        if (cmd === 'createLink') {
          const url = window.prompt('Адрес ссылки (https://… или /страница/)', 'https://');
          if (!url || url === 'https://') return;
          document.execCommand('createLink', false, url);
        } else if (cmd === 'formatBlock') {
          document.execCommand('formatBlock', false, '<' + btn.dataset.arg + '>');
        } else {
          document.execCommand(cmd, false, null);
        }
        sync();
      });
    });
    const form = ed.closest('form');
    if (form) form.addEventListener('submit', () => { if (!ed.classList.contains('is-source')) code.value = area.innerHTML; });
  });

  // ---------- Слаг из названия (пока слаг не правили руками)
  const map = { а: 'a', б: 'b', в: 'v', г: 'g', д: 'd', е: 'e', ё: 'e', ж: 'zh', з: 'z', и: 'i', й: 'y', к: 'k', л: 'l', м: 'm', н: 'n', о: 'o', п: 'p', р: 'r', с: 's', т: 't', у: 'u', ф: 'f', х: 'kh', ц: 'ts', ч: 'ch', ш: 'sh', щ: 'shch', ъ: '', ы: 'y', ь: '', э: 'e', ю: 'yu', я: 'ya' };
  const slugify = (s) => s.toLowerCase().split('').map((c) => (c in map ? map[c] : c)).join('').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
  $$('[data-slug-from]').forEach((slug) => {
    const src = slug.form.querySelector('[name="' + slug.dataset.slugFrom + '"]');
    if (!src) return;
    let touched = slug.value !== '';
    slug.addEventListener('input', () => { touched = slug.value !== ''; });
    src.addEventListener('input', () => { if (!touched) slug.value = slugify(src.value).slice(0, 180); });
  });

  // ---------- Превью выбранной картинки
  $$('[data-upload]').forEach((input) => {
    input.addEventListener('change', () => {
      const box = input.closest('.adm-upload').querySelector('[data-upload-preview]');
      const file = input.files && input.files[0];
      if (!box || !file || !file.type.startsWith('image/')) return;
      const img = document.createElement('img');
      img.alt = '';
      img.src = URL.createObjectURL(file);
      box.replaceChildren(img);
    });
  });

  // ---------- Иконки: превью выбранной
  document.addEventListener('change', (e) => {
    const sel = e.target.closest('[data-icon-select]');
    if (!sel) return;
    const prev = sel.parentElement.querySelector('[data-icon-preview] use');
    if (prev && sprite) prev.setAttribute('href', sprite + '#' + (sel.value || 'star'));
  });

  // ---------- Повторяющиеся строки (цифры, преимущества, особые даты)
  $$('[data-rows]').forEach((box) => {
    const list = box.querySelector('[data-rows-list]');
    const tpl = box.querySelector('[data-rows-template]');
    let n = list.children.length + 1000;
    box.querySelector('[data-row-add]').addEventListener('click', () => {
      const html = tpl.innerHTML.replace(/__i__/g, String(n++));
      list.insertAdjacentHTML('beforeend', html);
      const first = list.lastElementChild.querySelector('input, select');
      if (first) first.focus();
    });
    box.addEventListener('click', (e) => {
      const rm = e.target.closest('[data-row-remove]');
      if (rm) rm.closest('.adm-rows__row').remove();
    });
  });

  // ---------- Часы работы: «как в понедельник»
  $$('[data-hours-copy]').forEach((btn) => btn.addEventListener('click', () => {
    const inputs = $$('input', btn.parentElement);
    inputs.slice(1).forEach((i) => { i.value = inputs[0].value; });
  }));

  // ---------- Счётчик символов для SEO
  $$('[data-count]').forEach((el) => {
    const limit = +el.dataset.count;
    const out = document.createElement('span');
    out.className = 'adm-help';
    el.after(out);
    const upd = () => {
      out.textContent = el.value.length + ' / ' + limit + ' рекомендуемых символов';
      out.style.color = el.value.length > limit ? 'var(--err)' : '';
    };
    el.addEventListener('input', upd);
    upd();
  });

  // ---------- Предупреждение о несохранённых изменениях
  $$('form[data-dirty-guard]').forEach((form) => {
    let dirty = false;
    form.addEventListener('input', () => { dirty = true; });
    form.addEventListener('change', () => { dirty = true; });
    form.addEventListener('submit', () => { window.__admSubmitting = true; });
    window.addEventListener('beforeunload', (e) => {
      if (dirty && !window.__admSubmitting) { e.preventDefault(); e.returnValue = ''; }
    });
  });
})();

// Категории: показываем только группу выбранного раздела
(function () {
  document.querySelectorAll('[data-filter-by]').forEach((box) => {
    const select = box.form && box.form.querySelector('[name="' + box.dataset.filterBy + '"]');
    if (!select) return;
    const apply = () => {
      box.querySelectorAll('[data-group]').forEach((g) => { g.hidden = select.value !== '' && g.dataset.group !== select.value; });
    };
    select.addEventListener('change', apply);
    apply();
  });
})();
