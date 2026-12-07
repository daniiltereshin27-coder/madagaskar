<?php
/**
 * Автоархив акций: раз в сутки переносит в архив акции, у которых прошла дата окончания.
 * На сайте они пропадают сразу (условие date_to >= сегодня есть в каждом запросе), cron наводит порядок в базе
 * и в админке. Пример для crontab (каждый день в 00:05):
 *
 *   5 0 * * * /usr/bin/php /var/www/madagatc/scripts/cron/archive.php >> /var/www/madagatc/storage/logs/cron.log 2>&1
 */
declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\Core\DB;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$n = DB::query('UPDATE promotions SET archived = 1 WHERE archived = 0 AND date_to < ?', [date('Y-m-d')])->rowCount();
// Заодно чистим журнал попыток входа старше суток
DB::query('DELETE FROM login_attempts WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);

echo date('Y-m-d H:i:s') . " — в архив перенесено акций: $n\n";
