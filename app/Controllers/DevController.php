<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;

/** Служебные страницы для разработки (доступны только при env = dev). */
final class DevController
{
    public function ui(): string
    {
        return View::page('pages/dev-ui', [], ['title' => 'Дизайн-система', 'robots' => 'noindex']);
    }
}
