<?php
declare(strict_types=1);

namespace App\Admin;

use App\Core\DB;

/**
 * Вход в админку: сессия, роли, защита от перебора паролей.
 * Роли: admin — всё; editor (контент-менеджер) — всё, кроме пользователей и настроек.
 */
final class Auth
{
    private const MAX_ATTEMPTS = 5;      // неудачных попыток с одного IP…
    private const WINDOW_MIN = 15;       // …за столько минут — и вход блокируется на это же время
    private const IDLE_HOURS = 8;        // сессия без действий живёт столько часов

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $secure = ($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off';
        session_name('mdg_admin');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    public static function user(): ?array
    {
        self::start();
        $id = (int) ($_SESSION['admin_id'] ?? 0);
        if ($id === 0) {
            return null;
        }
        if (time() - (int) ($_SESSION['admin_seen'] ?? 0) > self::IDLE_HOURS * 3600) {
            self::logout();
            return null;
        }
        static $user = null;
        if ($user === null || (int) $user['id'] !== $id) {
            $user = DB::one('SELECT id, email, name, role FROM users WHERE id = ? AND active = 1', [$id]);
        }
        if (!$user) {
            self::logout();
            return null;
        }
        $_SESSION['admin_seen'] = time();
        return $user;
    }

    public static function isAdmin(): bool
    {
        return (self::user()['role'] ?? '') === 'admin';
    }

    /** @return string|null текст ошибки или null при успехе */
    public static function attempt(string $email, string $password): ?string
    {
        $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 64);
        $since = date('Y-m-d H:i:s', time() - self::WINDOW_MIN * 60);
        DB::query('DELETE FROM login_attempts WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
        $fails = (int) DB::value('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND created_at >= ?', [$ip, $since]);
        if ($fails >= self::MAX_ATTEMPTS) {
            return 'Слишком много попыток входа. Попробуйте через ' . self::WINDOW_MIN . ' минут.';
        }

        $user = DB::one('SELECT id, password_hash FROM users WHERE email = ? AND active = 1', [mb_strtolower(trim($email))]);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            DB::insert('login_attempts', ['ip' => $ip, 'created_at' => date('Y-m-d H:i:s')]);
            return 'Неверный e-mail или пароль.';
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            DB::query('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }
        DB::query('DELETE FROM login_attempts WHERE ip = ?', [$ip]);
        DB::query('UPDATE users SET last_login_at = ? WHERE id = ?', [date('Y-m-d H:i:s'), $user['id']]);

        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $user['id'];
        $_SESSION['admin_seen'] = time();
        unset($_SESSION['_csrf']);
        return null;
    }

    public static function logout(): void
    {
        self::start();
        $_SESSION = [];
        session_regenerate_id(true);
    }

    /** Проверка CSRF-токена для всех POST-запросов админки. */
    public static function checkCsrf(): void
    {
        self::start();
        $token = (string) ($_POST['_csrf'] ?? '');
        if ($token === '' || !hash_equals((string) ($_SESSION['_csrf'] ?? ''), $token)) {
            http_response_code(419);
            exit('Страница устарела. Вернитесь назад, обновите её и повторите действие.');
        }
    }

    /** Сообщение на следующую страницу («Сохранено»). */
    public static function flash(?string $message = null, string $type = 'ok'): ?array
    {
        self::start();
        if ($message !== null) {
            $_SESSION['_flash'] = [$type, $message];
            return null;
        }
        $f = $_SESSION['_flash'] ?? null;
        unset($_SESSION['_flash']);
        return $f;
    }
}
