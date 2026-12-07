<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Простой роутер: шаблоны вида /shops/{slug}/ или /{section:shops|restaurants}/.
 * По умолчанию параметр совпадает с одним сегментом пути [^/]+.
 */
final class Router
{
    /** @var array<int, array{method:string, regex:string, names:array, handler:callable|array}> */
    private array $routes = [];

    public function get(string $pattern, callable|array $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, callable|array $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    public function any(string $pattern, callable|array $handler): void
    {
        $this->add('GET', $pattern, $handler);
        $this->add('POST', $pattern, $handler);
    }

    private function add(string $method, string $pattern, callable|array $handler): void
    {
        $names = [];
        $regex = preg_replace_callback(
            '#\{(\w+)(?::([^}]+))?\}#',
            static function (array $m) use (&$names): string {
                $names[] = $m[1];
                return '(' . ($m[2] ?? '[^/]+') . ')';
            },
            $pattern
        );
        $this->routes[] = [
            'method'  => $method,
            'regex'   => '#^' . $regex . '$#u',
            'names'   => $names,
            'handler' => $handler,
        ];
    }

    public function dispatch(string $method, string $uri): void
    {
        // HEAD обрабатываем как GET (тело встроенный сервер и Apache отбросят сами)
        if ($method === 'HEAD') {
            $method = 'GET';
        }
        $path = rawurldecode(parse_url($uri, PHP_URL_PATH) ?: '/');
        $query = parse_url($uri, PHP_URL_QUERY);
        $qs = $query ? '?' . $query : '';

        // Канонизация адресов (как на текущем сайте): без index.php и со слешем в конце
        if (preg_match('#^(.*/)index\.php$#', $path, $m)) {
            redirect($m[1] . $qs, 301);
        }
        if ($method === 'GET' && !str_ends_with($path, '/') && !preg_match('#\.[a-z0-9]{2,5}$#i', $path)) {
            redirect($path . '/' . $qs, 301);
        }

        $allowed = [];
        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $m)) {
                continue;
            }
            if ($route['method'] !== $method) {
                $allowed[] = $route['method'];
                continue;
            }
            $params = array_combine($route['names'], array_slice($m, 1)) ?: [];
            $this->call($route['handler'], $params);
            return;
        }

        if ($allowed) {
            http_response_code(405);
            header('Allow: ' . implode(', ', array_unique($allowed)));
            echo 'Method Not Allowed';
            return;
        }

        // Редиректы из админки (старый URL → новый)
        $target = Redirects::find($path, $query ?? '');
        if ($target !== null) {
            redirect($target, 301);
        }

        throw new HttpException(404);
    }

    private function call(callable|array $handler, array $params): void
    {
        if (is_array($handler) && is_string($handler[0])) {
            $handler = [new $handler[0](), $handler[1]];
        }
        $result = $handler($params);
        if (is_string($result)) {
            echo $result;
        }
    }
}
