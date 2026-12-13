<?php
/**
 * Пример конфигурации. Скопируйте в config/config.php и заполните.
 * Всё, что меняет контент-менеджер (телефоны, часы, соцсети, ключи 2ГИС, коды Метрики),
 * хранится в админке → «Настройки», а не здесь.
 */
return [
    // dev — показывать ошибки и страницу /_ui/; prod — только логировать
    'env' => 'prod',

    // Основной адрес сайта без слеша в конце (используется в canonical, sitemap, OG).
    // Пусто — адрес берётся из запроса (на каком домене открыт сайт). На рабочем домене лучше указать явно.
    'base_url' => 'https://madagatc.ru',

    // true — сайт закрыт от индексации: robots.txt «Disallow: /», meta robots и заголовок X-Robots-Tag noindex.
    // Перед запуском поставить false.
    'noindex' => false,

    'timezone' => 'Europe/Moscow',

    // База данных (PDO). MySQL 8 / MariaDB 10.6+.
    'db' => [
        'dsn'  => 'mysql:host=localhost;dbname=madagatc;charset=utf8mb4',
        'user' => 'madagatc',
        'pass' => '',
    ],

    // Отправка писем: 'mail' — встроенная функция PHP, 'smtp' — через SMTP-сервер
    'mail' => [
        'transport' => 'mail',
        'from'      => 'noreply@madagatc.ru',
        'from_name' => 'ТРЦ «Мадагаскар»',
        'smtp' => [
            'host'   => 'smtp.example.ru',
            'port'   => 465,
            'secure' => 'ssl',
            'user'   => '',
            'pass'   => '',
        ],
    ],

    // Секрет для подписи CSRF-токенов и служебных ссылок: длинная случайная строка
    'app_key' => 'замените-на-случайную-строку-из-64-символов',
];
