<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;

final class ErrorController
{
    public function show(int $status): void
    {
        http_response_code($status);
        $template = $status === 404 || $status === 410 ? 'pages/404' : 'pages/error';
        echo View::page($template, ['status' => $status], [
            'title'  => $status === 404 ? 'Страница не найдена' : 'Ошибка',
            'robots' => 'noindex',
        ]);
    }
}
