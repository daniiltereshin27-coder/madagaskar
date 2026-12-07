# Сайт ТРЦ «Мадагаскар» (madagatc.ru)

PHP 8.2+ и MySQL 8 / MariaDB 10.6+, без фреймворков. Фронт — чистый HTML/CSS/JS.
URL и логика текущего сайта — `current-site-urls.md`. Материалы заказа (ТЗ, макеты) хранятся вне репозитория.

> Раздел об установке на хостинг (PHP, MySQL, cron, права на uploads, логотип, ключ 2ГИС, коды Метрики) дописывается на последнем этапе.

## Структура

```
public/            корень сайта: index.php (front controller), .htaccess, assets/, uploads/
app/Core/          роутер, БД (PDO), настройки, шаблоны, хелперы
app/Controllers/   контроллеры страниц
app/Models/        работа с данными
app/Views/         PHP-шаблоны (layouts/, partials/, pages/)
app/Admin/         админка
config/            config.example.php → config.php, defaults.php (настройки по умолчанию), routes.php
database/          schema.sql, seed.sql, migrations/
scripts/           download-assets.sh (материалы), build/ (сборка статики), import/ (перенос контента)
storage/           логи и кэш (должна быть доступна на запись)
```

## Локальная разработка

1. Положить в корень `assets.tsv` из материалов заказа и скачать исходники: `bash scripts/download-assets.sh` (макеты → `mockups/`, картинки → `src/`, `seed/`).
2. Собрать статику (нужен Node.js 20+): `npm install`, затем `npm run build:assets` —
   шрифты, SVG-спрайт иконок, картинки WebP 640/1280/1920, видео MP4 + WebM.
   Готовые файлы лежат в `public/assets/` и входят в репозиторий — на хостинге Node не нужен.
3. Скопировать `config/config.example.php` в `config/config.php`, поставить `'env' => 'dev'`.
4. Запустить: `php -S localhost:8080 -t public public/index.php`.
   Витрина дизайн-системы (только в dev): http://localhost:8080/_ui/

## Где что менять

- **Логотип** — `app/Views/partials/logo.php` (условный SVG) или загрузка файла в админке → «Настройки».
- **Цвета, радиусы, шрифты** — токены в начале `public/assets/css/app.css`.
- **Иконки** — список `LUCIDE` и `BRANDS` в `scripts/build/assets.mjs`, затем `npm run build:assets icons`.

## Решения

Принятые по ходу работы решения там, где ТЗ не даёт ответа.

1. **URL.** Сверены с текущим сайтом (обход 07.12.2026, `current-site-urls.md`), совпадают с таблицей ТЗ. Адреса страниц со слешем в конце, `index.php` убирается 301-редиректом. Старый поиск `/shops/search/` → 301 на `/search/`.
2. **www или без www.** Сейчас сайт открывается на `www.madagatc.ru`, а в robots.txt указан `Host: madagatc.ru`. Правило в `public/.htaccess` подготовлено, но закомментировано: выбрать вариант при запуске и указать его же в `config.php → base_url`.
3. **Метрика.** Номер счётчика текущего сайта (30249687) взят в настройки по умолчанию, чтобы не потерять историю. В режиме `dev` счётчик не подключается.
4. **Видео первого экрана.** Исходник был в HEVC 10 bit (не воспроизводится в части браузеров) — перекодирован в H.264 (MP4) и VP9 (WebM), 1600 px, без звука, оба файла меньше 0,5 МБ. Постер — `hero-poster` в WebP.
5. **Иконки соцсетей.** В Lucide нет знаков брендов — VK, Telegram и Дзен нарисованы отдельно и лежат в том же спрайте.
6. **Картинки.** Сайт отдаёт WebP с `srcset` (640/1280/1920). Если исходник уже 1920 px, крупнее он не растягивается.
