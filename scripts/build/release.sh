#!/usr/bin/env bash
# Сборка одного архива для передачи и заливки на хостинг по FTP.
#
#   PHP="php" VERSION=1.1 bash scripts/build/release.sh
#
# Кладёт в release/ архив madagatc-v<версия>-<дата>.zip, внутри — папка madagatc-v<версия>/:
#   CODEX.md            — пошаговое задание: проверить локально, залить по FTP, проверить на домене;
#   ACCESS.txt          — e-mail и пароль администратора (НЕ заливать на хостинг);
#   madagatc/           — сайт целиком (код, картинки, видео, стили) — именно это заливается по FTP;
#                         madagatc/database/install.sql — база для импорта через phpMyAdmin;
#   local/madagatc.sqlite — та же база в SQLite: поднять сайт у себя без MySQL (на хостинг не заливать).
# В madagatc/config/config.php: env=prod, адрес сайта из запроса, сайт закрыт от индексации,
# доступ к MySQL — заполнить при заливке.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
PHP="${PHP:-php}"  # можно с ключами: PHP="php -c php.ini"
VERSION="${VERSION:-1.1}"
STAMP="$(date +%Y%m%d-%H%M)"
OUT="$ROOT/release"
NAME="madagatc-v$VERSION"
PKG="$OUT/build-$STAMP/$NAME"
BUILD="$PKG/madagatc"
mkdir -p "$BUILD"

# 1. Файлы сайта
cp -r "$ROOT/app" "$ROOT/public" "$BUILD/"
mkdir -p "$BUILD/config" "$BUILD/database" "$BUILD/scripts/cron" "$BUILD/storage"/{cache,logs,requests}
cp "$ROOT/config/defaults.php" "$ROOT/config/routes.php" "$ROOT/config/config.example.php" "$BUILD/config/"
cp "$ROOT/database/schema.sql" "$BUILD/database/"
cp "$ROOT/scripts/install.php" "$ROOT/scripts/export-mysql.php" "$BUILD/scripts/"
cp "$ROOT/scripts/cron/archive.php" "$BUILD/scripts/cron/"
cp "$ROOT/README.md" "$BUILD/"
# тестовые файлы разработки — не нужны на хостинге
rm -f "$BUILD/public/uploads/files/mediakit-demo.pdf"
find "$BUILD/public/uploads" -name '.DS_Store' -delete

# 2. Рабочий config.php
APP_KEY="$($PHP -r 'echo bin2hex(random_bytes(32));')"
cat > "$BUILD/config/config.php" <<PHPCONF
<?php
/**
 * Рабочие настройки сайта на хостинге. Заполните доступ к базе данных (раздел db).
 * Перед запуском на основном домене: noindex => false и base_url => 'https://madagatc.ru'.
 */
\$c = require __DIR__ . '/config.example.php';
\$c['env'] = 'prod';

// Пусто — адрес берётся из запроса (сайт работает на любом домене, к которому его привяжут)
\$c['base_url'] = '';

// Сайт закрыт от индексации: robots.txt «Disallow: /», meta robots и X-Robots-Tag noindex
\$c['noindex'] = true;

// База данных MySQL: данные из панели хостинга
\$c['db'] = [
    'dsn'  => 'mysql:host=localhost;dbname=ИМЯ_БАЗЫ;charset=utf8mb4',
    'user' => 'ПОЛЬЗОВАТЕЛЬ_БАЗЫ',
    'pass' => 'ПАРОЛЬ_БАЗЫ',
];

// Письма о заявках: 'mail' — почта хостинга; если письма не доходят — 'smtp' и данные ящика в \$c['mail']['smtp']
\$c['mail']['transport'] = 'mail';
\$c['mail']['from'] = 'noreply@madagatc.ru';

\$c['app_key'] = '$APP_KEY';

// Только для проверки на своём компьютере, без MySQL (на хостинге переменная не задана — строки не действуют):
//   MADAGATC_SQLITE=/путь/к/local/madagatc.sqlite php -S 127.0.0.1:8080 -t public public/index.php
if (\$sqlite = getenv('MADAGATC_SQLITE')) {
    \$c['db'] = ['dsn' => 'sqlite:' . \$sqlite, 'user' => null, 'pass' => null];
    \$c['mail']['transport'] = 'log';  // письма — в storage/logs/mail.log, никуда не отправляются
}

return \$c;
PHPCONF

# 3. Доступ к закрытым папкам и перенаправление в public/, если домен смотрит в корень архива
cat > "$BUILD/.htaccess" <<'HT'
# Если домен привязан к этой папке (а не к public/): закрываем служебные папки и отправляем всё в public/
Options -Indexes
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteRule ^(app|config|database|scripts|storage)(/|$) - [F,L]
    RewriteRule ^(README\.md|INSTALL\.txt|\.htaccess)$ - [F,L]
    RewriteCond %{REQUEST_URI} !^/public/
    RewriteRule ^(.*)$ public/$1 [L]
</IfModule>
HT
for d in app config database scripts storage; do
  printf '# Служебная папка — из браузера недоступна\n<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Deny from all\n</IfModule>\n' > "$BUILD/$d/.htaccess"
done

# 4. База и администратор
ADMIN_EMAIL="${ADMIN_EMAIL:-admin@madagatc.ru}"
ADMIN_PASS="$($PHP -r 'echo substr(strtr(base64_encode(random_bytes(12)), "+/=", "xyz"), 0, 16);')"
$PHP "$ROOT/scripts/export-mysql.php" "$BUILD/database/install.sql" "--admin=$ADMIN_EMAIL:$ADMIN_PASS" "--public=$BUILD/public"
mkdir -p "$PKG/local"
$PHP "$ROOT/scripts/build/sqlite-from-dump.php" "$BUILD/database/install.sql" "$PKG/local/madagatc.sqlite"
cat > "$PKG/ACCESS.txt" <<TXT
Вход в админку сайта ТРЦ «Мадагаскар»
Адрес: /admin/ на любом домене, где развёрнут сайт (локально — http://127.0.0.1:8080/admin/)
E-mail: $ADMIN_EMAIL
Пароль: $ADMIN_PASS
Подходит и для локальной копии (local/madagatc.sqlite), и для хостинга после импорта install.sql.
Пароль лучше сменить после первого входа: /admin/profile/ (ссылка с именем в меню админки). Этот файл на хостинг не заливать.
TXT

# 5. Инструкция
cp "$ROOT/scripts/build/INSTALL.txt" "$BUILD/INSTALL.txt"
sed -e "s/{{VERSION}}/$VERSION/g" -e "s/{{DATE}}/$(date +%d.%m.%Y)/g" -e "s/{{COMMIT}}/$(git -C "$ROOT" rev-parse --short HEAD 2>/dev/null || echo '-')/g" \
  "$ROOT/scripts/build/CODEX.md" > "$PKG/CODEX.md"

# 6. Архив
( cd "$OUT/build-$STAMP" && tar -a -c -f "$OUT/$NAME-$STAMP.zip" "$NAME" )
rm -rf "$OUT/build-$STAMP"
echo "Готово: $OUT/$NAME-$STAMP.zip"
