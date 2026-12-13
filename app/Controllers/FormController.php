<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\Mailer;
use App\Models\Content;

/**
 * Приём заявок со всех форм сайта: POST /forms/{форма}/.
 *   question — «Задать вопрос» (подвал, контакты), greeting — видеопоздравление (главная),
 *   lottery — участие в розыгрыше (страница мероприятия, с фото чека), rent — аренда, advertising — реклама.
 * Защита: CSRF-токен, honeypot (поле website_url), не быстрее 3 секунд после открытия страницы,
 * не больше 5 заявок одного типа с одного IP за 10 минут. Заявка пишется в requests и уходит письмом.
 * Ответ — JSON для app.js; без JavaScript — возврат на страницу формы с ?sent=1.
 */
final class FormController
{
    /**
     * Форма → тип заявки в админке, поля (имя → максимум символов), обязательные, поле телефона для проверки,
     * тема письма, текст после отправки.
     */
    private const FORMS = [
        'question' => [
            'type' => 'question', 'subject' => 'Вопрос с сайта',
            'fields' => ['name' => 100, 'contact' => 150, 'message' => 3000],
            'required' => ['name', 'contact', 'message'],
            'thanks' => 'Спасибо! Ваш вопрос отправлен, мы ответим в ближайшее время.',
        ],
        'greeting' => [
            'type' => 'video_greeting', 'subject' => 'Заявка на видеопоздравление',
            'fields' => ['name' => 100, 'phone' => 30, 'date' => 10, 'comment' => 1000],
            'required' => ['name', 'phone'], 'phone' => 'phone',
            'thanks' => 'Спасибо. Ваше сообщение отправлено.',
        ],
        'lottery' => [
            'type' => 'lottery', 'subject' => 'Участие в розыгрыше',
            'fields' => ['name' => 150, 'phone' => 30, 'receipt' => 60, 'event_id' => 10],
            'required' => ['name', 'phone', 'receipt', 'event_id'], 'phone' => 'phone',
            'thanks' => 'Спасибо! Вы зарегистрированы в розыгрыше.',
        ],
        'rent' => [
            'type' => 'rent', 'subject' => 'Заявка на аренду',
            'fields' => ['name' => 100, 'phone' => 30, 'company' => 150, 'profile' => 100, 'area' => 50],
            'required' => ['name', 'phone'], 'phone' => 'phone',
            'thanks' => 'Спасибо! Менеджер свяжется с вами в течение рабочего дня.',
        ],
        'advertising' => [
            'type' => 'advertising', 'subject' => 'Заявка на рекламу',
            'fields' => ['name' => 100, 'phone' => 30, 'company' => 150, 'format' => 255, 'comment' => 2000],
            'required' => ['name', 'phone'], 'phone' => 'phone',
            'thanks' => 'Спасибо! Менеджер свяжется с вами в течение рабочего дня.',
        ],
    ];

    private const LABELS = [
        'name' => 'Имя', 'phone' => 'Телефон', 'contact' => 'Телефон или e-mail', 'message' => 'Вопрос',
        'company' => 'Компания', 'profile' => 'Профиль бизнеса', 'area' => 'Площадь, м²', 'format' => 'Формат рекламы',
        'comment' => 'Комментарий', 'date' => 'Дата показа', 'receipt' => 'Номер чека', 'event_id' => 'Мероприятие',
    ];

    /** Фото чека: до 8 МБ, только картинки; хранится вне public/ и отдаётся только через админку. */
    private const RECEIPT_MAX = 8 * 1048576;
    private const RECEIPT_MIME = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/heic' => 'heic'];

    public function submit(array $p): string
    {
        $form = self::FORMS[$p['type']];
        $type = $form['type'];
        $page = (string) ($_POST['_page'] ?? '/');
        $page = preg_match('#^/[a-z0-9/_-]*$#i', $page) ? $page : '/';

        if (!hash_equals(csrf_token(), (string) ($_POST['_csrf'] ?? ''))) {
            return $this->reply(false, 'Страница устарела. Обновите её и отправьте форму ещё раз.', $page, 419);
        }
        $ts = (int) ($_POST['_ts'] ?? 0);
        if (trim((string) ($_POST['website_url'] ?? '')) !== '' || $ts <= 0 || time() - $ts < 3) {
            // Похоже на бота: делаем вид, что всё хорошо, но ничего не сохраняем
            return $this->reply(true, $form['thanks'], $page);
        }

        $data = [];
        foreach ($form['fields'] as $name => $max) {
            $v = is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
            $v = mb_check_encoding($v, 'UTF-8') ? $v : mb_convert_encoding($v, 'UTF-8', 'UTF-8');  // битые байты — прочь
            $keepLines = in_array($name, ['message', 'comment'], true);
            $v = (string) preg_replace($keepLines ? '/[\x00-\x09\x0B-\x1F\x7F]/u' : '/[\x00-\x1F\x7F]/u', $keepLines ? '' : ' ', $v);
            $data[$name] = mb_substr(trim($v), 0, $max);
        }
        foreach ($form['required'] as $name) {
            if ($data[$name] === '') {
                return $this->reply(false, 'Заполните все обязательные поля.', $page, 422);
            }
        }
        if (isset($form['phone']) && strlen(preg_replace('/\D+/', '', $data[$form['phone']])) < 10) {
            return $this->reply(false, 'Проверьте номер телефона.', $page, 422);
        }
        if ($type === 'question' && !filter_var($data['contact'], FILTER_VALIDATE_EMAIL) && strlen(preg_replace('/\D+/', '', $data['contact'])) < 10) {
            return $this->reply(false, 'Укажите телефон или e-mail, чтобы мы могли ответить.', $page, 422);
        }
        if ($type === 'video_greeting' && $data['date'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['date'])) {
            $data['date'] = '';
        }
        if (($_POST['consent'] ?? '') !== '1') {
            return $this->reply(false, 'Нужно согласие на обработку персональных данных.', $page, 422);
        }

        $eventTitle = '';
        if ($type === 'lottery') {
            $event = DB::one('SELECT id, title FROM events WHERE id = ? AND active = 1 AND lottery = 1', [(int) $data['event_id']]);
            if (!$event) {
                return $this->reply(false, 'Регистрация в этом розыгрыше закрыта.', $page, 422);
            }
            $data['event_id'] = (string) $event['id'];
            $eventTitle = (string) $event['title'];
        }

        $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 64);
        $recent = (int) DB::value('SELECT COUNT(*) FROM requests WHERE type = ? AND ip = ? AND created_at > ?', [$type, $ip, date('Y-m-d H:i:s', time() - 600)]);
        if ($recent >= 5) {
            return $this->reply(false, 'Заявка уже отправлена. Если нужно что-то добавить, позвоните нам.', $page, 429);
        }

        $file = '';
        if ($type === 'lottery') {
            $file = $this->receipt();
            if ($file === null) {
                return $this->reply(false, 'Приложите фото чека: JPG, PNG или WebP до 8 МБ.', $page, 422);
            }
        }

        $payload = array_filter($data, static fn ($v) => $v !== '');
        $id = DB::insert('requests', [
            'type' => $type, 'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE), 'file' => $file,
            'page' => $page, 'ip' => $ip, 'status' => 'new', 'created_at' => date('Y-m-d H:i:s'),
        ]);

        $text = $form['subject'] . "\n\n";
        foreach ($payload as $k => $v) {
            if ($k === 'event_id') {
                $v = $eventTitle;
            } elseif ($k === 'date') {
                $v = date('d.m.Y', strtotime($v));
            }
            $text .= (self::LABELS[$k] ?? $k) . ': ' . $v . "\n";
        }
        if ($file !== '') {
            $text .= "Фото чека — в заявке в админке.\n";
        }
        $text .= "\nСтраница: " . base_url($page) . "\nЗаявка в админке: " . base_url('/admin/requests/' . $id . '/') . "\n";
        Mailer::send($this->recipients($type), $form['subject'] . ' — ' . ($payload['company'] ?? $payload['name']), $text);

        return $this->reply(true, $form['thanks'], $page);
    }

    /** Сохраняет фото чека в storage/requests/; null — файла нет или он не подходит. */
    private function receipt(): ?string
    {
        $f = $_FILES['receipt_photo'] ?? null;
        if (!is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            return null;
        }
        if ($f['size'] > self::RECEIPT_MAX) {
            return null;
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) ?: '';
        $ext = self::RECEIPT_MIME[$mime] ?? null;
        if ($ext === null) {
            return null;
        }
        $dir = ROOT . '/storage/requests';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $name = date('Ymd-His') . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
        return move_uploaded_file($f['tmp_name'], $dir . '/' . $name) ? $name : null;
    }

    /** Кому письмо: у рекламы — свой адрес со страницы «Реклама», иначе общий; аренда — общий + отдел аренды. */
    private function recipients(string $type): array
    {
        $split = static fn (string $s): array => preg_split('/[\s,;]+/', $s, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $common = $split(setting('email_requests')) ?: $split(setting('email'));
        return match ($type) {
            'advertising' => $split((string) (Content::advPage()['email_requests'] ?? '')) ?: $common,
            'rent' => array_merge($common, $split(setting('email_rent'))),
            default => $common,
        };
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
