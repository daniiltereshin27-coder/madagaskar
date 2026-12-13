<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\Mailer;
use App\Models\Content;

/**
 * Приём заявок с форм сайта: POST /forms/{тип}/.
 * Защита: CSRF-токен, honeypot (поле website_url), не быстрее 3 секунд после открытия страницы,
 * не больше 5 заявок одного типа с одного IP за 10 минут. Заявка пишется в requests и уходит письмом.
 * Ответ — JSON для app.js; без JavaScript — возврат на страницу формы с ?sent=1.
 */
final class FormController
{
    /** Тип → поля (имя → максимум символов), обязательные, тема письма. */
    private const FORMS = [
        'rent' => [
            'fields'   => ['name' => 100, 'phone' => 30, 'company' => 150, 'profile' => 100, 'area' => 50],
            'required' => ['name', 'phone'],
            'subject'  => 'Заявка на аренду',
        ],
        'advertising' => [
            'fields'   => ['name' => 100, 'phone' => 30, 'company' => 150, 'format' => 255, 'comment' => 2000],
            'required' => ['name', 'phone'],
            'subject'  => 'Заявка на рекламу',
        ],
    ];

    private const LABELS = [
        'name' => 'Имя', 'phone' => 'Телефон', 'company' => 'Компания', 'profile' => 'Профиль бизнеса',
        'area' => 'Площадь, м²', 'format' => 'Формат рекламы', 'comment' => 'Комментарий',
    ];

    public function submit(array $p): string
    {
        $type = $p['type'];
        $form = self::FORMS[$type];
        $page = (string) ($_POST['_page'] ?? '/');
        $page = preg_match('#^/[a-z0-9/_-]*$#i', $page) ? $page : '/';

        if (!hash_equals(csrf_token(), (string) ($_POST['_csrf'] ?? ''))) {
            return $this->reply(false, 'Страница устарела. Обновите её и отправьте форму ещё раз.', $page, 419);
        }
        $ts = (int) ($_POST['_ts'] ?? 0);
        if (trim((string) ($_POST['website_url'] ?? '')) !== '' || $ts <= 0 || time() - $ts < 3) {
            // Похоже на бота: делаем вид, что всё хорошо, но ничего не сохраняем
            return $this->reply(true, $this->thanks(), $page);
        }

        $data = [];
        foreach ($form['fields'] as $name => $max) {
            $v = is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
            $v = mb_check_encoding($v, 'UTF-8') ? $v : mb_convert_encoding($v, 'UTF-8', 'UTF-8');  // битые байты — прочь
            $data[$name] = mb_substr(trim((string) preg_replace('/[\x00-\x09\x0B-\x1F\x7F]/u', '', $v)), 0, $max);
        }
        foreach ($form['required'] as $name) {
            if ($data[$name] === '') {
                return $this->reply(false, 'Заполните имя и телефон.', $page, 422);
            }
        }
        if (strlen(preg_replace('/\D+/', '', $data['phone'])) < 10) {
            return $this->reply(false, 'Проверьте номер телефона.', $page, 422);
        }
        if (($_POST['consent'] ?? '') !== '1') {
            return $this->reply(false, 'Нужно согласие на обработку персональных данных.', $page, 422);
        }

        $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 64);
        $recent = (int) DB::value('SELECT COUNT(*) FROM requests WHERE type = ? AND ip = ? AND created_at > ?', [$type, $ip, date('Y-m-d H:i:s', time() - 600)]);
        if ($recent >= 5) {
            return $this->reply(false, 'Заявка уже отправлена. Если нужно что-то добавить, позвоните нам.', $page, 429);
        }

        $payload = array_filter($data, static fn ($v) => $v !== '');
        $id = DB::insert('requests', [
            'type' => $type, 'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE),
            'page' => $page, 'ip' => $ip, 'status' => 'new', 'created_at' => date('Y-m-d H:i:s'),
        ]);

        $text = $form['subject'] . " с сайта\n\n";
        foreach ($payload as $k => $v) {
            $text .= (self::LABELS[$k] ?? $k) . ': ' . $v . "\n";
        }
        $text .= "\nСтраница: " . base_url($page) . "\nЗаявка в админке: " . base_url('/admin/requests/' . $id . '/') . "\n";
        Mailer::send($this->recipients($type), $form['subject'] . ' — ' . ($payload['company'] ?? $payload['name']), $text);

        return $this->reply(true, $this->thanks(), $page);
    }

    /** Кому письмо: у рекламы — свой адрес со страницы «Реклама», иначе общий; аренда — общий + отдел аренды. */
    private function recipients(string $type): array
    {
        $split = static fn (string $s): array => preg_split('/[\s,;]+/', $s, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $common = $split(setting('email_requests'));
        return match ($type) {
            'advertising' => $split((string) (Content::advPage()['email_requests'] ?? '')) ?: $common,
            'rent' => array_merge($common, $split(setting('email_rent'))),
            default => $common,
        };
    }

    private function thanks(): string
    {
        return 'Спасибо! Менеджер свяжется с вами в течение рабочего дня.';
    }

    private function reply(bool $ok, string $message, string $page, int $status = 200): string
    {
        $json = str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
        if (!$json) {
            redirect($page . ($ok ? '?sent=1' : ''), 303);
        }
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        return json_encode(['ok' => $ok, 'message' => $message], JSON_UNESCAPED_UNICODE);
    }
}
