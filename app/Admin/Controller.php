<?php
declare(strict_types=1);

namespace App\Admin;

use App\Core\DB;
use App\Core\HttpException;
use App\Core\Settings;
use App\Core\Str;
use App\Core\View;
use RuntimeException;

/**
 * Админка /admin/: вход, сводка, общий CRUD по описаниям из Resources,
 * настройки, первый экран главной, страница «Арендаторам», заявки, профиль.
 */
final class Controller
{
    public function __construct()
    {
        Auth::start();
        header('X-Robots-Tag: noindex, nofollow');
        header('X-Frame-Options: DENY');
        header('Cache-Control: no-store');
        header("Referrer-Policy: same-origin");
    }

    // ------------------------------------------------------------------ вход

    public function login(): string
    {
        if (Auth::user()) {
            redirect('/admin/');
        }
        $error = null;
        $email = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Auth::checkCsrf();
            $email = trim((string) ($_POST['email'] ?? ''));
            $error = Auth::attempt($email, (string) ($_POST['password'] ?? ''));
            if ($error === null) {
                $back = (string) ($_SESSION['admin_back'] ?? '/admin/');
                unset($_SESSION['admin_back']);
                redirect(str_starts_with($back, '/admin/') ? $back : '/admin/');
            }
        }
        return View::partial('admin/login', ['error' => $error, 'email' => $email]);
    }

    public function logout(): void
    {
        Auth::checkCsrf();
        Auth::logout();
        redirect('/admin/login/');
    }

    // ------------------------------------------------------------------ сводка

    public function dashboard(): string
    {
        $this->guard();
        $today = date('Y-m-d');
        $stats = [
            ['Арендаторы', (int) DB::value('SELECT COUNT(*) FROM tenants WHERE active = 1'), '/admin/tenants/', 'store'],
            ['Действующие акции', (int) DB::value('SELECT COUNT(*) FROM promotions WHERE active = 1 AND archived = 0 AND date_to >= ?', [$today]), '/admin/promotions/', 'percent'],
            ['Предстоящие мероприятия', (int) DB::value('SELECT COUNT(*) FROM events WHERE active = 1 AND COALESCE(ends_at, starts_at) >= ?', [$today . ' 00:00:00']), '/admin/events/', 'calendar'],
            ['Новые заявки', (int) DB::value("SELECT COUNT(*) FROM requests WHERE status = 'new'"), '/admin/requests/?status=new', 'mail'],
        ];
        return $this->render('admin/dashboard', [
            'stats'    => $stats,
            'requests' => DB::all("SELECT * FROM requests WHERE status = 'new' ORDER BY id DESC LIMIT 6"),
            'expiring' => DB::all('SELECT id, title, date_to FROM promotions WHERE active = 1 AND archived = 0 AND date_to BETWEEN ? AND ? ORDER BY date_to LIMIT 8',
                [$today, date('Y-m-d', strtotime('+7 days'))]),
        ], 'Сводка');
    }

    // ------------------------------------------------------------------ общий CRUD

    public function index(array $p): string
    {
        $res = $this->resource($p['res']);
        $alias = isset($res['alias']) ? $res['alias'] . '.' : '';
        $where = ['1 = 1'];
        $params = [];
        $q = trim((string) ($_GET['q'] ?? ''));
        if ($q !== '' && !empty($res['search'])) {
            $where[] = '(' . implode(' OR ', array_map(static fn ($c) => "LOWER($c) LIKE ?", $res['search'])) . ')';
            array_push($params, ...array_fill(0, count($res['search']), '%' . mb_strtolower($q) . '%'));
        }
        $active = [];
        foreach ($res['filters'] ?? [] as $key => $f) {
            $v = (string) ($_GET[$key] ?? '');
            if ($v === '' || !array_key_exists($v, ($f['options'])())) {
                continue;
            }
            $active[$key] = $v;
            if (isset($f['sql'])) {
                [$sql, $prm] = ($f['sql'])($v);
                $where[] = $sql;
                array_push($params, ...$prm);
            } else {
                $where[] = $f['where'];
                $params[] = $v;
            }
        }
        $from = $res['from'] ?? $res['table'];
        $perPage = $res['per_page'] ?? 50;
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $total = (int) DB::value("SELECT COUNT(*) FROM $from WHERE " . implode(' AND ', $where), $params);
        $rows = DB::all(
            'SELECT ' . ($res['select'] ?? '*') . " FROM $from WHERE " . implode(' AND ', $where)
            . ' ORDER BY ' . $res['order'] . ' LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage),
            $params
        );
        return $this->render('admin/list', [
            'res' => $res, 'rows' => $rows, 'q' => $q, 'filters' => $active,
            'total' => $total, 'page' => $page, 'pages' => (int) ceil($total / $perPage), 'alias' => $alias,
        ], $res['title']);
    }

    public function edit(array $p): string
    {
        $res = $this->resource($p['res']);
        $id = isset($p['id']) ? (int) $p['id'] : 0;
        if ($id === 0 && ($res['create'] ?? true) === false) {
            throw new HttpException(404);
        }
        $old = $id ? $this->find($res, $id) : null;
        $errors = [];
        $row = $old ?? $this->defaults($res);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Auth::checkCsrf();
            try {
                $newId = $this->save($res, $old);
                Auth::flash($old ? 'Изменения сохранены.' : 'Запись создана.');
                redirect(isset($_POST['_close']) ? '/admin/' . $res['name'] . '/' : '/admin/' . $res['name'] . '/' . $newId . '/');
            } catch (RuntimeException $e) {
                if ($e instanceof \PDOException) {
                    error_log((string) $e);
                    $errors[] = 'Не удалось сохранить: ошибка базы данных.' . (\App\Core\Config::isDev() ? ' ' . $e->getMessage() : ' Подробности — в журнале ошибок.');
                } else {
                    $errors[] = $e->getMessage();
                }
                $row = array_merge($row, array_map(static fn ($v) => is_string($v) ? trim($v) : $v, $_POST));
                $row['_posted'] = true;
            }
        }

        // Связанные данные для формы
        foreach ($res['fields'] as $f) {
            $type = $f['type'] ?? '';
            if ($type === 'multiselect' && !isset($row['_posted'])) {
                $row[$f['name']] = $old ? array_map('intval', array_column(DB::all(
                    "SELECT {$f['pivot']['key']} AS k FROM {$f['pivot']['table']} WHERE {$f['pivot']['fk']} = ?", [$id]), 'k')) : [];
            } elseif ($type === 'gallery') {
                $row[$f['name']] = $old ? DB::all("SELECT id, image, sort FROM {$f['table']} WHERE {$f['fk']} = ? ORDER BY sort, id", [$id]) : [];
            }
        }

        $title = $old ? ($old['title'] ?? $old['email'] ?? $old['old_url'] ?? ('#' . $id)) : 'Добавить ' . $res['one'];
        return $this->render('admin/form', ['res' => $res, 'row' => $row, 'old' => $old, 'errors' => $errors], (string) $title);
    }

    public function delete(array $p): void
    {
        $res = $this->resource($p['res']);
        Auth::checkCsrf();
        $row = $this->find($res, (int) $p['id']);
        if (($res['delete'] ?? true) === false || (isset($res['can_delete']) && !($res['can_delete'])($row))) {
            Auth::flash('Эту запись удалить нельзя.', 'error');
        } else {
            DB::query("DELETE FROM {$res['table']} WHERE id = ?", [(int) $p['id']]);
            Auth::flash('Запись удалена.');
        }
        redirect('/admin/' . $res['name'] . '/');
    }

    /** Сохранение записи. Сначала проверки, потом загрузка файлов — чтобы не плодить файлы при ошибке в форме. */
    private function save(array $res, ?array $old): int
    {
        $fields = array_values(array_filter($res['fields'], static fn ($f) => isset($f['type']) && (!isset($f['when']) || ($f['when'])($old ?? []))));
        $data = [];
        $errors = [];
        $in = static fn (string $k): string => trim((string) ($_POST[$k] ?? ''));

        foreach ($fields as $f) {
            $name = $f['name'];
            $label = $f['label'] ?? '';
            switch ($f['type']) {
                case 'text': case 'textarea': case 'url': case 'email': case 'icon':
                    $v = $in($name);
                    $max = $f['max'] ?? ($f['type'] === 'textarea' ? 2000 : 255);
                    if (mb_strlen($v) > $max) {
                        $errors[] = "«{$label}»: не длиннее $max символов.";
                    }
                    if ($f['type'] === 'url' && $v !== '' && !preg_match('#^https?://#i', $v)) {
                        $v = 'https://' . $v;
                    }
                    if ($f['type'] === 'email' && $v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
                        $errors[] = "«{$label}»: проверьте адрес.";
                    }
                    $data[$name] = $v;
                    break;
                case 'slug':
                    $data[$name] = Str::slug($in($name) ?: $in($f['source']));
                    break;
                case 'html':
                    $data[$name] = Html::clean((string) ($_POST[$name] ?? ''));
                    break;
                case 'number':
                    $data[$name] = (int) $in($name);
                    break;
                case 'checkbox':
                    $data[$name] = isset($_POST[$name]) ? 1 : 0;
                    break;
                case 'date':
                    $v = $in($name);
                    $data[$name] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) ? $v : null;
                    break;
                case 'datetime':
                    $v = $in($name);
                    $ts = $v !== '' ? strtotime($v) : false;
                    $data[$name] = $ts ? date('Y-m-d H:i:00', $ts) : null;
                    break;
                case 'select':
                    $v = $in($name);
                    $opts = ($f['options'])();
                    // Пустой выбор: NULL для связей (tenant_id), пустая строка для простых колонок (age)
                    $data[$name] = $v !== '' && array_key_exists($v, $opts) ? $v : (array_key_exists('empty_value', $f) ? $f['empty_value'] : (isset($f['empty']) ? null : ''));
                    break;
                case 'hours':
                    $h = [];
                    foreach (array_keys(self::DAYS) as $d) {
                        $v = trim((string) ($_POST[$name][$d] ?? ''));
                        if ($v !== '') {
                            $h[$d] = mb_substr($v, 0, 40);
                        }
                    }
                    $data[$name] = json_encode((object) $h, JSON_UNESCAPED_UNICODE);
                    break;
                case 'socials':
                    $s = [];
                    foreach (array_keys(self::SOCIALS) as $k) {
                        $v = trim((string) ($_POST[$name][$k] ?? ''));
                        if ($v !== '') {
                            $s[$k] = preg_match('#^https?://#i', $v) ? $v : 'https://' . ltrim($v, '/');
                        }
                    }
                    $data[$name] = json_encode((object) $s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;
                case 'password':
                    $v = (string) ($_POST[$name] ?? '');
                    if ($v !== '') {
                        if (mb_strlen($v) < 10) {
                            $errors[] = 'Пароль — не короче 10 символов.';
                        }
                        $data[$name] = password_hash($v, PASSWORD_DEFAULT);
                    }
                    break;
                case 'seo':
                    $data['seo_title'] = mb_substr($in('seo_title'), 0, 255);
                    $data['seo_description'] = mb_substr($in('seo_description'), 0, 500);
                    $data['seo_h1'] = mb_substr($in('seo_h1'), 0, 255);
                    break;
                case 'image':
                case 'file':
                    // Пока только «удалить»/текущее значение; загрузка — ниже
                    $data[$name] = isset($_POST['_del_' . $name]) ? '' : (string) ($old[$name] ?? '');
                    if ($f['type'] === 'file' && $in($name . '_url') !== '' && !Uploads::has($name)) {
                        $data[$name] = $in($name . '_url');
                    }
                    if (!empty($f['required']) && $data[$name] === '' && !Uploads::has($name)) {
                        $errors[] = "Загрузите «{$label}».";
                    }
                    continue 2;
            }
            if (!empty($f['required']) && ($data[$name] ?? null) === null || !empty($f['required']) && $data[$name] === '') {
                $errors[] = "Заполните поле «{$label}».";
            }
        }

        // Слаг: пустой — из названия, занятый — с номером (-2, -3…)
        foreach ($fields as $f) {
            if ($f['type'] === 'slug') {
                $name = $f['name'];
                if ($data[$name] === '') {
                    $errors[] = 'Не получилось составить адрес страницы — заполните название.';
                    continue;
                }
                $data[$name] = $this->uniqueSlug($res['table'], $name, $data[$name], $old['id'] ?? 0, isset($f['scope']) ? [$f['scope'], $data[$f['scope']] ?? null] : null);
            }
        }

        if (!$errors && isset($res['before_save'])) {
            try {
                $data = ($res['before_save'])($data, $old);
            } catch (RuntimeException $e) {
                $errors[] = $e->getMessage();
            }
        }

        // Уникальные поля — после нормализации в before_save (адрес редиректа приводится к пути)
        foreach ($fields as $f) {
            $name = $f['name'];
            if (!empty($f['unique']) && ($data[$name] ?? '') !== '') {
                $exists = DB::value("SELECT id FROM {$res['table']} WHERE $name = ? AND id <> ?", [$data[$name], $old['id'] ?? 0]);
                if ($exists) {
                    $errors[] = "«{$f['label']}»: такое значение уже есть.";
                }
            }
        }
        if ($errors) {
            throw new RuntimeException(implode("\n", array_unique($errors)));
        }

        // Загрузка файлов
        foreach ($fields as $f) {
            if (($f['type'] === 'image' || $f['type'] === 'file') && Uploads::has($f['name'])) {
                $file = Uploads::take($f['name']);
                if ($f['type'] === 'image' && !empty($f['logo'])) {
                    $data[$f['name']] = Uploads::logo($file);
                } elseif ($f['type'] === 'image') {
                    $base = Uploads::image($file, $f['dir']);
                    $data[$f['name']] = !empty($f['single']) ? Uploads::preview($base) : $base;
                } else {
                    $data[$f['name']] = Uploads::file($file, $f['dir'], $f['allowed']);
                }
            }
        }

        $data = array_filter($data, static fn ($k) => !in_array($k, ['categories', 'gallery'], true), ARRAY_FILTER_USE_KEY);
        if (in_array($res['table'], ['tenants', 'pages', 'tenant_page'], true)) {
            $data['updated_at'] = date('Y-m-d H:i:s');
        }

        DB::pdo()->beginTransaction();
        try {
            if ($old) {
                DB::update($res['table'], $data, 'id = :_id', ['_id' => $old['id']]);
                $id = (int) $old['id'];
            } else {
                $id = DB::insert($res['table'], $data);
            }
            foreach ($fields as $f) {
                if ($f['type'] === 'multiselect') {
                    $pv = $f['pivot'];
                    $valid = [];
                    foreach (($f['grouped'])() as $group) {
                        $valid += $group['items'];
                    }
                    DB::query("DELETE FROM {$pv['table']} WHERE {$pv['fk']} = ?", [$id]);
                    foreach (array_unique(array_map('intval', (array) ($_POST[$f['name']] ?? []))) as $key) {
                        if (isset($valid[$key])) {
                            DB::insert($pv['table'], [$pv['fk'] => $id, $pv['key'] => $key]);
                        }
                    }
                }
            }
            if (isset($res['after_save'])) {
                ($res['after_save'])($id, $data + ($old ?? []));
            }
            if ($old) {
                $this->redirectOnMove($res['table'], $old, $data + $old);
            }
            DB::pdo()->commit();
        } catch (\Throwable $e) {
            DB::pdo()->rollBack();
            throw $e;
        }

        // Галереи — после записи (нужен id)
        foreach ($fields as $f) {
            if ($f['type'] === 'gallery') {
                $this->saveGallery($f, $id);
            }
        }
        return $id;
    }

    /**
     * Сменился адрес страницы (ЧПУ, у арендатора — ещё и раздел): старый адрес сам получает 301 на новый,
     * старые редиректы на прежний адрес перенацеливаются, петли убираются (п. 10.2 ТЗ).
     */
    private function redirectOnMove(string $table, array $before, array $after): void
    {
        $url = static function (array $r) use ($table): ?string {
            return match ($table) {
                'tenants' => ($code = DB::value('SELECT code FROM sections WHERE id = ?', [(int) $r['section_id']])) ? '/' . $code . '/' . $r['slug'] . '/' : null,
                'promotions' => '/promotions/' . $r['slug'] . '/',
                'events' => '/events/' . $r['slug'] . '/',
                default => null,
            };
        };
        $from = $url($before);
        $to = $url($after);
        if ($from === null || $to === null || $from === $to) {
            return;
        }
        DB::query('DELETE FROM redirects WHERE old_url = ?', [$to]);
        DB::query('UPDATE redirects SET new_url = ? WHERE new_url = ?', [$to, $from]);
        if (DB::value('SELECT id FROM redirects WHERE old_url = ?', [$from])) {
            DB::query('UPDATE redirects SET new_url = ?, active = 1 WHERE old_url = ?', [$to, $from]);
        } else {
            DB::insert('redirects', ['old_url' => $from, 'new_url' => $to, 'active' => 1]);
        }
    }

    private function saveGallery(array $f, int $id): void
    {
        $name = $f['name'];
        foreach ((array) ($_POST[$name . '_del'] ?? []) as $imgId) {
            $img = DB::one("SELECT image FROM {$f['table']} WHERE id = ? AND {$f['fk']} = ?", [(int) $imgId, $id]);
            if ($img) {
                DB::query("DELETE FROM {$f['table']} WHERE id = ?", [(int) $imgId]);
                Uploads::deleteImage($img['image']);
            }
        }
        foreach ((array) ($_POST[$name . '_sort'] ?? []) as $imgId => $sort) {
            DB::query("UPDATE {$f['table']} SET sort = ? WHERE id = ? AND {$f['fk']} = ?", [(int) $sort, (int) $imgId, $id]);
        }
        $sort = (int) DB::value("SELECT COALESCE(MAX(sort), 0) FROM {$f['table']} WHERE {$f['fk']} = ?", [$id]);
        $field = $name . '_new';
        for ($i = 0, $n = Uploads::count($field); $i < $n; $i++) {
            if (Uploads::has($field, $i)) {
                $base = Uploads::image(Uploads::take($field, $i), $f['dir']);
                DB::insert($f['table'], [$f['fk'] => $id, 'image' => $base, 'sort' => ++$sort]);
            }
        }
    }

    private function uniqueSlug(string $table, string $col, string $slug, int $id, ?array $scope): string
    {
        $slug = substr($slug, 0, 180);
        $candidate = $slug;
        for ($i = 2; $i < 100; $i++) {
            $sql = "SELECT id FROM $table WHERE $col = ? AND id <> ?";
            $params = [$candidate, $id];
            if ($scope) {
                $sql .= " AND {$scope[0]} = ?";
                $params[] = $scope[1];
            }
            if (!DB::value($sql, $params)) {
                return $candidate;
            }
            $candidate = $slug . '-' . $i;
        }
        return $slug . '-' . bin2hex(random_bytes(2));
    }

    // ------------------------------------------------------------------ настройки и одиночные страницы

    public const DAYS = ['mon' => 'Пн', 'tue' => 'Вт', 'wed' => 'Ср', 'thu' => 'Чт', 'fri' => 'Пт', 'sat' => 'Сб', 'sun' => 'Вс'];
    public const SOCIALS = ['vk' => 'ВКонтакте', 'tg' => 'Telegram', 'max' => 'MAX', 'dzen' => 'Дзен', 'ok' => 'Одноклассники', 'youtube' => 'YouTube', 'rutube' => 'Rutube'];

    /** Настройки сайта (только администратор). */
    public function settings(): string
    {
        $this->guard('admin');
        return $this->settingsForm('settings', 'Настройки сайта', SettingsForm::site());
    }

    /** Первый экран главной: видео, постер, тексты (доступно контент-менеджеру). */
    public function hero(): string
    {
        $this->guard();
        return $this->settingsForm('hero', 'Главная — первый экран и тексты блоков', SettingsForm::hero());
    }

    private function settingsForm(string $route, string $title, array $groups): string
    {
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Auth::checkCsrf();
            try {
                $values = SettingsForm::collect($groups, Settings::all());
                foreach (SettingsForm::keys($groups) as $k) {
                    Settings::set($k, (string) $values[$k]);
                }
                Auth::flash('Настройки сохранены.');
                redirect('/admin/' . $route . '/');
            } catch (RuntimeException $e) {
                $errors[] = $e->getMessage();
            }
        }
        return $this->render('admin/settings', ['groups' => $groups, 'values' => Settings::all(), 'errors' => $errors, 'route' => $route], $title);
    }

    /** Страница «Арендаторам»: цифры, преимущества, логотипы, галерея, контакты менеджера. */
    public function tenantPage(): string
    {
        $this->guard();
        $row = DB::one('SELECT * FROM tenant_page ORDER BY id LIMIT 1');
        $data = json_decode((string) ($row['data'] ?? ''), true) ?: [];
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Auth::checkCsrf();
            try {
                $data = SettingsForm::collect(SettingsForm::tenantPage(), $data);
                $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                if ($row) {
                    DB::query('UPDATE tenant_page SET data = ?, updated_at = ? WHERE id = ?', [$json, date('Y-m-d H:i:s'), $row['id']]);
                } else {
                    DB::insert('tenant_page', ['data' => $json, 'updated_at' => date('Y-m-d H:i:s')]);
                }
                Auth::flash('Страница сохранена.');
                redirect('/admin/tenant-page/');
            } catch (RuntimeException $e) {
                $errors[] = $e->getMessage();
            }
        }
        return $this->render('admin/settings', ['groups' => SettingsForm::tenantPage(), 'values' => $data, 'errors' => $errors, 'route' => 'tenant-page', 'publicUrl' => '/tenant/'], 'Страница «Арендаторам»');
    }

    /** Страница «Реклама»: первый экран, аудитория, «Почему у нас», шаги, менеджер, медиакит. Форматы — отдельный раздел. */
    public function advPage(): string
    {
        $this->guard();
        $row = DB::one('SELECT * FROM adv_page ORDER BY id LIMIT 1');
        $data = json_decode((string) ($row['data'] ?? ''), true) ?: [];
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Auth::checkCsrf();
            try {
                $data = SettingsForm::collect(SettingsForm::advPage(), $data);
                $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                if ($row) {
                    DB::query('UPDATE adv_page SET data = ?, updated_at = ? WHERE id = ?', [$json, date('Y-m-d H:i:s'), $row['id']]);
                } else {
                    DB::insert('adv_page', ['data' => $json, 'updated_at' => date('Y-m-d H:i:s')]);
                }
                Auth::flash('Страница сохранена.');
                redirect('/admin/adv-page/');
            } catch (RuntimeException $e) {
                $errors[] = $e->getMessage();
            }
        }
        return $this->render('admin/settings', ['groups' => SettingsForm::advPage(), 'values' => $data, 'errors' => $errors, 'route' => 'adv-page', 'publicUrl' => '/advertising/'], 'Страница «Реклама»');
    }

    // ------------------------------------------------------------------ заявки

    public const REQUEST_TYPES = [
        'question'       => 'Вопрос',
        'video_greeting' => 'Видеопоздравление',
        'lottery'        => 'Розыгрыш',
        'rent'           => 'Аренда',
        'advertising'    => 'Реклама',
    ];

    public function requests(): string
    {
        $this->guard();
        $where = ['1 = 1'];
        $params = [];
        $type = (string) ($_GET['type'] ?? '');
        $status = (string) ($_GET['status'] ?? '');
        if (isset(self::REQUEST_TYPES[$type])) {
            $where[] = 'type = ?';
            $params[] = $type;
        }
        if (in_array($status, ['new', 'done'], true)) {
            $where[] = 'status = ?';
            $params[] = $status;
        }
        $perPage = 50;
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $total = (int) DB::value('SELECT COUNT(*) FROM requests WHERE ' . implode(' AND ', $where), $params);
        $rows = DB::all('SELECT * FROM requests WHERE ' . implode(' AND ', $where) . ' ORDER BY id DESC LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage), $params);
        $counts = array_column(DB::all("SELECT type, COUNT(*) AS n FROM requests WHERE status = 'new' GROUP BY type"), 'n', 'type');
        return $this->render('admin/requests', [
            'rows' => $rows, 'type' => $type, 'status' => $status, 'counts' => $counts,
            'total' => $total, 'page' => $page, 'pages' => (int) ceil($total / $perPage),
        ], 'Заявки');
    }

    public function request(array $p): string
    {
        $this->guard();
        $row = DB::one('SELECT * FROM requests WHERE id = ?', [(int) $p['id']]) ?? throw new HttpException(404);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Auth::checkCsrf();
            $status = ($_POST['status'] ?? '') === 'done' ? 'done' : 'new';
            DB::query('UPDATE requests SET status = ? WHERE id = ?', [$status, $row['id']]);
            Auth::flash($status === 'done' ? 'Заявка отмечена как обработанная.' : 'Заявка снова в новых.');
            redirect(isset($_POST['_back']) ? '/admin/requests/' : '/admin/requests/' . $row['id'] . '/');
        }
        return $this->render('admin/request', ['row' => $row, 'payload' => json_decode($row['payload'], true) ?: []], 'Заявка №' . $row['id']);
    }

    /**
     * Вложение заявки (фото чека). Хранится вне public/ — в storage/requests/, отдаётся только после входа.
     */
    public function requestFile(array $p): void
    {
        $this->guard();
        $file = (string) DB::value('SELECT file FROM requests WHERE id = ?', [(int) $p['id']]);
        $path = ROOT . '/storage/requests/' . basename($file);
        if ($file === '' || !is_file($path)) {
            throw new HttpException(404);
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: 'application/octet-stream';
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/heic', 'application/pdf'], true)) {
            $mime = 'application/octet-stream';
        }
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: inline; filename="' . basename($path) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
    }

    // ------------------------------------------------------------------ профиль

    public function profile(): string
    {
        $user = $this->guard();
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Auth::checkCsrf();
            $hash = (string) DB::value('SELECT password_hash FROM users WHERE id = ?', [$user['id']]);
            $new = (string) ($_POST['password'] ?? '');
            if (!password_verify((string) ($_POST['current'] ?? ''), $hash)) {
                $errors[] = 'Текущий пароль указан неверно.';
            } elseif (mb_strlen($new) < 10) {
                $errors[] = 'Новый пароль — не короче 10 символов.';
            } elseif ($new !== ($_POST['password2'] ?? '')) {
                $errors[] = 'Пароли не совпадают.';
            } else {
                DB::query('UPDATE users SET password_hash = ?, name = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 190), $user['id']]);
                Auth::flash('Пароль изменён.');
                redirect('/admin/profile/');
            }
        }
        return $this->render('admin/profile', ['user' => $user, 'errors' => $errors], 'Мой профиль');
    }

    // ------------------------------------------------------------------ служебное

    /** Требует входа (и роли admin, если указано). Возвращает пользователя. */
    private function guard(string $role = ''): array
    {
        $user = Auth::user();
        if (!$user) {
            if ($_SERVER['REQUEST_METHOD'] === 'GET') {
                $_SESSION['admin_back'] = $_SERVER['REQUEST_URI'] ?? '/admin/';
            }
            redirect('/admin/login/');
        }
        if ($role === 'admin' && $user['role'] !== 'admin') {
            http_response_code(403);
            echo $this->render('admin/forbidden', [], 'Нет доступа');
            exit;
        }
        return $user;
    }

    private function resource(string $name): array
    {
        $this->guard();
        $res = Resources::get($name) ?? throw new HttpException(404);
        if (($res['role'] ?? '') === 'admin') {
            $this->guard('admin');
        }
        return $res;
    }

    private function find(array $res, int $id): array
    {
        $sql = isset($res['from'])
            ? 'SELECT ' . $res['select'] . ' FROM ' . $res['from'] . ' WHERE ' . $res['alias'] . '.id = ?'
            : "SELECT * FROM {$res['table']} WHERE id = ?";
        return DB::one($sql, [$id]) ?? throw new HttpException(404);
    }

    private function defaults(array $res): array
    {
        $row = [];
        foreach ($res['fields'] as $f) {
            if (isset($f['name'])) {
                $row[$f['name']] = $f['default'] ?? '';
            }
        }
        // Фильтр списка подставляется в новую запись: «Добавить» из баннеров карусели → место «карусель»
        foreach (['place', 'type', 'section_id'] as $k) {
            if (isset($_GET[$k]) && array_key_exists($k, $row)) {
                $row[$k] = (string) $_GET[$k];
            }
        }
        return $row;
    }

    private function render(string $view, array $data, string $title): string
    {
        $user = Auth::user();
        $content = View::partial($view, $data + ['user' => $user]);
        return View::partial('admin/layout', [
            'content' => $content,
            'title'   => $title,
            'user'    => $user,
            'flash'   => Auth::flash(),
            'newRequests' => $user ? (int) DB::value("SELECT COUNT(*) FROM requests WHERE status = 'new'") : 0,
        ]);
    }
}
