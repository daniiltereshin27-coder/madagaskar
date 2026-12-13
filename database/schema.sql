-- Схема БД сайта ТРЦ «Мадагаскар». MySQL 8 / MariaDB 10.6+, utf8mb4.
-- Установка: php scripts/install.php (создаёт таблицы, администратора и, по желанию, демо-данные).
-- Индексы вынесены в отдельные CREATE INDEX в конце файла.

CREATE TABLE users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL,
    name VARCHAR(190) NOT NULL DEFAULT '',
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(16) NOT NULL DEFAULT 'editor',          -- admin | editor
    active TINYINT(1) NOT NULL DEFAULT 1,
    last_login_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE settings (
    name VARCHAR(64) NOT NULL PRIMARY KEY,
    value TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Разделы каталога: shops, restaurants, entertainment, services
CREATE TABLE sections (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(32) NOT NULL,
    title VARCHAR(190) NOT NULL,
    filter_label VARCHAR(190) NOT NULL DEFAULT '',          -- «Подбор магазинов»
    all_label VARCHAR(190) NOT NULL DEFAULT '',             -- «Все магазины»
    similar_label VARCHAR(190) NOT NULL DEFAULT '',         -- «Похожие магазины»
    sort INT NOT NULL DEFAULT 0,
    seo_title VARCHAR(255) NOT NULL DEFAULT '',
    seo_description VARCHAR(500) NOT NULL DEFAULT '',
    seo_h1 VARCHAR(255) NOT NULL DEFAULT '',
    UNIQUE (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    section_id INT UNSIGNED NOT NULL,
    title VARCHAR(190) NOT NULL,
    slug VARCHAR(190) NOT NULL,
    sort INT NOT NULL DEFAULT 0,
    UNIQUE (section_id, slug),
    FOREIGN KEY (section_id) REFERENCES sections (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Арендаторы. Картинки хранятся как «база» пути: /uploads/tenants/acoola-logo → -640.webp, -1280.webp, -1920.webp
CREATE TABLE tenants (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    section_id INT UNSIGNED NOT NULL,
    slug VARCHAR(190) NOT NULL,
    title VARCHAR(190) NOT NULL,
    floor VARCHAR(8) NOT NULL DEFAULT '1',                  -- 1, 2, 3, 4, park (Уличный парк)
    place VARCHAR(32) NOT NULL DEFAULT '',                  -- место на схеме, например 2-14
    logo VARCHAR(255) NOT NULL DEFAULT '',
    photo VARCHAR(255) NOT NULL DEFAULT '',
    excerpt VARCHAR(500) NOT NULL DEFAULT '',
    description TEXT NULL,
    phone VARCHAR(64) NOT NULL DEFAULT '',
    hours TEXT NULL,                                        -- JSON: {"mon":"10:00–21:00", … "sun":"…"}
    website VARCHAR(255) NOT NULL DEFAULT '',
    socials TEXT NULL,                                      -- JSON: {"vk":"https://…","tg":"…"}
    tags VARCHAR(500) NOT NULL DEFAULT '',                  -- слова для поиска через запятую
    scheme_id VARCHAR(64) NOT NULL DEFAULT '',              -- id организации в 2ГИС (схема этажей)
    on_home TINYINT(1) NOT NULL DEFAULT 0,                  -- «Показывать на главной» (вкладки «Магазины / Еда / Развлечения»)
    active TINYINT(1) NOT NULL DEFAULT 1,
    sort INT NOT NULL DEFAULT 0,
    old_url VARCHAR(255) NOT NULL DEFAULT '',
    seo_title VARCHAR(255) NOT NULL DEFAULT '',
    seo_description VARCHAR(500) NOT NULL DEFAULT '',
    seo_h1 VARCHAR(255) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    UNIQUE (section_id, slug),
    FOREIGN KEY (section_id) REFERENCES sections (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tenant_category (
    tenant_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (tenant_id, category_id),
    FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tenant_images (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT UNSIGNED NOT NULL,
    image VARCHAR(255) NOT NULL,
    sort INT NOT NULL DEFAULT 0,
    FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Акции. Дата окончания обязательна: после неё акция уходит в архив (cron + условие в запросах)
CREATE TABLE promotions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(190) NOT NULL,
    title VARCHAR(255) NOT NULL,
    subtitle VARCHAR(255) NOT NULL DEFAULT '',
    image VARCHAR(255) NOT NULL DEFAULT '',
    tenant_id INT UNSIGNED NULL,
    date_from DATE NULL,
    date_to DATE NOT NULL,
    body TEXT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    archived TINYINT(1) NOT NULL DEFAULT 0,
    sort INT NOT NULL DEFAULT 0,
    seo_title VARCHAR(255) NOT NULL DEFAULT '',
    seo_description VARCHAR(500) NOT NULL DEFAULT '',
    seo_h1 VARCHAR(255) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (slug),
    FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE events (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(190) NOT NULL,
    title VARCHAR(255) NOT NULL,
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NULL,
    time_text VARCHAR(190) NOT NULL DEFAULT '',             -- «с 12:00 до 16:00» (если время не точное)
    place VARCHAR(255) NOT NULL DEFAULT '',
    image VARCHAR(255) NOT NULL DEFAULT '',
    excerpt VARCHAR(500) NOT NULL DEFAULT '',
    body TEXT NULL,
    rules_url VARCHAR(255) NOT NULL DEFAULT '',             -- «Правила акции» (файл или страница)
    lottery TINYINT(1) NOT NULL DEFAULT 0,                  -- показывать форму лотереи
    active TINYINT(1) NOT NULL DEFAULT 1,
    seo_title VARCHAR(255) NOT NULL DEFAULT '',
    seo_description VARCHAR(500) NOT NULL DEFAULT '',
    seo_h1 VARCHAR(255) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE event_images (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    event_id INT UNSIGNED NOT NULL,
    image VARCHAR(255) NOT NULL,
    sort INT NOT NULL DEFAULT 0,
    FOREIGN KEY (event_id) REFERENCES events (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Баннеры: place = hero (главный слайдер) | carousel (карусель на главной)
CREATE TABLE banners (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    place VARCHAR(16) NOT NULL,
    title VARCHAR(255) NOT NULL DEFAULT '',                 -- для alt и админки
    image VARCHAR(255) NOT NULL,
    image_mobile VARCHAR(255) NOT NULL DEFAULT '',
    link VARCHAR(255) NOT NULL DEFAULT '',
    sort INT NOT NULL DEFAULT 0,
    date_from DATE NULL,
    date_to DATE NULL,
    active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Карточки главной: type = shoppers (Для покупателей) | kids (Детям)
CREATE TABLE home_blocks (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    type VARCHAR(16) NOT NULL,
    title VARCHAR(255) NOT NULL,
    text VARCHAR(500) NOT NULL DEFAULT '',
    icon VARCHAR(64) NOT NULL DEFAULT '',
    tone VARCHAR(16) NOT NULL DEFAULT 'peach',
    image VARCHAR(255) NOT NULL DEFAULT '',
    link VARCHAR(255) NOT NULL DEFAULT '',
    sort INT NOT NULL DEFAULT 0,
    active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Страница «Арендаторам»: цифры, преимущества, логотипы, галерея, контакты менеджера (JSON)
CREATE TABLE tenant_page (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    data TEXT NOT NULL,
    updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Страница «Реклама»: первый экран, аудитория, «Почему у нас», шаги, менеджер, медиакит (JSON)
CREATE TABLE adv_page (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    data TEXT NOT NULL,
    updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Рекламные форматы (карточки на странице «Реклама» и список в форме заявки)
CREATE TABLE adv_formats (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    text VARCHAR(500) NOT NULL DEFAULT '',
    image VARCHAR(255) NOT NULL DEFAULT '',
    sort INT NOT NULL DEFAULT 0,
    active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Текстовые страницы (политика ПДн и т.п.)
CREATE TABLE pages (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(190) NOT NULL,
    title VARCHAR(255) NOT NULL,
    body TEXT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    seo_title VARCHAR(255) NOT NULL DEFAULT '',
    seo_description VARCHAR(500) NOT NULL DEFAULT '',
    seo_h1 VARCHAR(255) NOT NULL DEFAULT '',
    updated_at DATETIME NULL,
    UNIQUE (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Заявки со всех форм: question, subscribe, video_greeting, lottery, rent
CREATE TABLE requests (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    type VARCHAR(32) NOT NULL,
    payload TEXT NOT NULL,                                  -- JSON с полями формы
    file VARCHAR(255) NOT NULL DEFAULT '',                  -- фото чека и т.п.
    page VARCHAR(255) NOT NULL DEFAULT '',
    ip VARCHAR(64) NOT NULL DEFAULT '',
    status VARCHAR(16) NOT NULL DEFAULT 'new',              -- new | done
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE subscribers (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE redirects (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    old_url VARCHAR(255) NOT NULL,
    new_url VARCHAR(255) NOT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    hits INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (old_url)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Попытки входа в админку (защита от перебора)
CREATE TABLE login_attempts (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    ip VARCHAR(64) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_tenants_list ON tenants (section_id, active, floor);
CREATE INDEX idx_tenants_title ON tenants (title);
CREATE INDEX idx_promotions_dates ON promotions (active, archived, date_to);
CREATE INDEX idx_promotions_tenant ON promotions (tenant_id);
CREATE INDEX idx_events_starts ON events (active, starts_at);
CREATE INDEX idx_banners_place ON banners (place, active, sort);
CREATE INDEX idx_home_blocks_type ON home_blocks (type, active, sort);
CREATE INDEX idx_adv_formats_active ON adv_formats (active, sort);
CREATE INDEX idx_requests_type ON requests (type, status, created_at);
CREATE INDEX idx_login_attempts_ip ON login_attempts (ip, created_at);
